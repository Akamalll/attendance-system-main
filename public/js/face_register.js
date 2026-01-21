// public/js/face_register.js
import { MediaPipeLoader } from './modules/mediapipeLoader.js';
import { CameraManager } from './modules/cameraManager.js';
import { UIController } from './modules/uiController.js';
import { EmbeddingService } from './modules/embeddingService.js';
import { AttributeService } from './modules/attributeService.js';
import { BlinkDetector } from './modules/blinkDetector.js';
import { FpLivenessService } from './modules/fp_liveness.js';

class FaceRegisterController {
  constructor() {
    // Configuration
    this.config = {
      // Attribute+liveness gate
      LOOP_INTERVAL_MS: 150,
      BBOX_SCALE: 1.3,
      ATTR_OK_FRAMES: 5,
      STABLE_FRAMES_REQUIRED: 6,
      STABILITY_PX_TOL: 10,
      // Frontal face thresholds
      YAW_MAX_DEG: 15,
      PITCH_MAX_DEG: 12,
      FRONTAL_FRAMES_REQUIRED: 6,
      // Timeouts
      AUTO_CAPTURE_TIMEOUT_MS: 25000,
      TIMEOUT_WARNING_MS: 15000,
      // Attribute thresholds (probability of presence)
      MASK_MAX_P: 0.5,
      GLASSES_MAX_P: 0.5,
      SUNGLASSES_MAX_P: 0.3,
    };

    // Core components
    this.ui = null;
    this.camera = null;
    this.landmarker = null;
    this.vision = null;
    this.drawingUtils = null;
    this.embedder = null;
    this.attrSvc = null;
    this.livenessSvc = null;
    this.blink = new BlinkDetector();
    this.loadedModels = [];

    // State
    this.running = false;
    this.rafId = null;
    this.lastVideoTime = -1;
    this.lastResult = null;
    this.stableFrames = 0;
    this.autoCaptureArmed = false;
    this.autoCaptureDone = false;
    this.autoTimeoutHandle = null;
    this.autoWarningHandle = null;
    this.timeoutWarningShown = false;

    // Recovery mechanism
    this.sessionStartTime = 0;
    this.maxRetries = 3;
    this.currentRetries = 0;

    // Attribute/liveness state
    this.liveOkStreak = 0;
    this.stableStreak = 0;
    this.frontalOkStreak = 0;
    this.prevBbox = null;
    this.lastAttrTick = 0;
    this.lastAttrProbs = null;

    // Camera warmup so autofocus/exposure can settle
    this.warmupMs = 500; // shorter delay before liveness/attributes/embedding
    this.warmupUntil = 0;
  }

  async initialize() {
    try {
      // Initialize UI first
      this.ui = new UIController();
      this.ui.setStatus('Loading library...');

      // Override UI event handlers
      this.ui.setPageUnloadHandler(() => this.cleanup());
      this.ui.setVisibilityChangeHandler(() => this.handleVisibilityChange());

      // Set button handlers
      this.ui.setStartButtonHandler(() => this.startCamera());
      this.ui.setResetButtonHandler(() => this.resetCapture());

      // Initialize other components
      this.camera = new CameraManager();

      // Load MediaPipe (via static helper)
      this.vision = await MediaPipeLoader.loadVision();

      // Load ONNX embedding model (ghostfacenet.onnx)
      this.embedder = new EmbeddingService("/models/ghostfacenet.onnx");
      try {
        console.log('Loading embedding model ghostfacenet.onnx');
        await this.embedder.load((msg, isError) => this.ui.setStatus(msg, !!isError));
        this.loadedModels.push('ghostfacenet');
        console.log('Loaded embedding model ghostfacenet.onnx');
      } catch (e) {
        // Proceed without embedding (controller will fall back to descriptor)
        console.warn("Embedding model not available, will use descriptor only.", e);
      }

      // Load ONNX attribute model (Qualcomm-like, 128x128)
      this.attrSvc = new AttributeService("/models/face_attr_model.onnx");
      try {
        console.log('Loading attribute model face_attr_model.onnx');
        await this.attrSvc.load((msg, isError) => this.ui.setStatus(msg, !!isError));
        this.loadedModels.push('face_attr_model');
        console.log('Loaded attribute model face_attr_model.onnx');
      } catch (e) {
        console.warn("Attribute model not available; liveness & attribute gates disabled.", e);
      }

      // Load Faceplugin liveness ONNX (fr_liveness.onnx) from /models
      this.livenessSvc = new FpLivenessService('/models/fr_liveness.onnx');
      try {
        console.log('Loading liveness model fr_liveness.onnx');
        await this.livenessSvc.load((msg, isError) => this.ui.setStatus(msg, !!isError));
        this.loadedModels.push('fr_liveness');
        console.log('Loaded liveness model fr_liveness.onnx');
      } catch (e) {
        console.warn('Liveness model not available; attribute gate only will be used.', e);
      }

      this.ui.setStatus('Click "Start Camera" to begin face registration.');
      console.log('Models loaded:', this.loadedModels.join(', '));
      console.log("Face register controller initialized");

    } catch (error) {
      console.error("Failed to initialize:", error);
      this.ui?.setStatus("Failed to load the MediaPipe library. Check your internet connection.", true);
    }
  }

  async createLandmarker() {
    try {
      this.ui.setStatus("Loading model...");
      this.landmarker = await MediaPipeLoader.createLandmarker(this.vision);
      this.ui.setStatus('Model loaded. Click "Start Camera".');
    } catch (error) {
      console.error("Failed to create landmarker:", error);
      this.ui.setStatus("Failed to load the MediaPipe model. Try refreshing the page.", true);
      throw error;
    }
  }

  async startCamera() {
    try {
      // Reset retry counter on manual start
      this.currentRetries = 0;

      // Create landmarker if not exists
      if (!this.landmarker) {
        await this.createLandmarker();
      }

      // Check secure context
      if (!this.camera.isSecureContext()) {
        this.ui.setStatus("getUserMedia requires HTTPS or localhost. Run on https:// or via php artisan serve.", true);
        return;
      }

      // Check browser support
      if (!navigator.mediaDevices?.getUserMedia) {
        this.ui.setStatus("Browser does not support camera access.", true);
        return;
      }

      this.ui.setStatus("Activating camera...");

      // Start camera and size canvas via CameraManager
      const { stream } = await this.camera.setupCamera(
        this.ui.getVideoElement(),
        this.ui.getCanvasElement(),
        (msg, isError) => this.ui.setStatus(msg, !!isError)
      );

      // Initialize drawing utils
      const ctx = this.ui.getCanvasContext();
      const { DrawingUtils } = this.vision;
      this.drawingUtils = new DrawingUtils(ctx);

      // Update UI state
      this.ui.updateButtonStates(true);
      this.ui.showLiveView();

      // Reset detection state
      this.resetState();

      // Set auto-capture timeout with warning
      this.setAutoCaptureTimeouts();

      // Give camera time to focus/expose before starting heavy checks
      this.warmupUntil = Date.now() + this.warmupMs;
      this.ui.setStatus("Camera on. Waiting for focus...");
      // Small extra guard: ensure first frame metadata is ready
      const videoEl = this.ui.getVideoElement();
      if (videoEl && videoEl.readyState < 2) {
        await new Promise(res => videoEl.addEventListener('loadeddata', res, { once: true }));
      }

      this.ui.setStatus("Camera ready. Face the camera and hold still...");
      this.startDetectionLoop();

    } catch (error) {
      console.error("Camera start failed:", error);
      this.ui.setStatus(CameraManager.humanizeGetUserMediaError(error), true);
      this.ui.updateButtonStates(false);
    }
  }

  startDetectionLoop() {
    this.running = true;
    this.sessionStartTime = Date.now();
    this.predictLoop();
  }

  async predictLoop() {
    if (!this.running || !this.landmarker || !this.ui.getVideoElement()) return;

    const render = async () => {
      if (!this.running) return;

      try {
        const video = this.ui.getVideoElement();
        const ctx = this.ui.getCanvasContext();
        const canvas = this.ui.getCanvasElement();

        ctx.clearRect(0, 0, canvas.width, canvas.height);

        const currentTime = performance.now();

        // Only detect if video frame changed
        if (this.lastVideoTime !== video.currentTime && video.videoWidth > 0) {
          this.lastVideoTime = video.currentTime;
          this.lastResult = this.landmarker.detectForVideo(video, currentTime);
        }

        if (this.lastResult?.faceLandmarks?.length > 0) {
          await this.processDetectedFace();
        } else {
          this.handleNoFaceDetected();
        }

      } catch (error) {
        console.error("Prediction error:", error);
        this.ui.setStatus("Error during face detection.", true);
      }

      if (this.running) {
        this.rafId = requestAnimationFrame(render);
      }
    };

    this.rafId = requestAnimationFrame(render);
  }

  async processDetectedFace() {
    const landmarks = this.lastResult.faceLandmarks[0];
    const video = this.ui.getVideoElement();
    const w = video.videoWidth || this.ui.getCanvasElement().width;
    const h = video.videoHeight || this.ui.getCanvasElement().height;

    // MediaPipe only used for cropping landmarks -> bbox

    // Throttle heavy attribute inference to ~150ms
    const now = Date.now();
    // Warmup gate: hold off attribute/embedding until camera stabilizes
    if (now < this.warmupUntil) {
      this.ui.setStatus("Waiting for camera focus...");
      return;
    }
    if (now - this.lastAttrTick < this.config.LOOP_INTERVAL_MS) {
      return;
    }
    this.lastAttrTick = now;

    // Compute square bbox around face
    const bbox = EmbeddingService.computeBbox(landmarks, w, h, this.config.BBOX_SCALE);

    // Stability check using bbox center movement
    const center = { x: bbox.x + bbox.w / 2, y: bbox.y + bbox.h / 2 };
    if (this.prevBbox) {
      const pc = { x: this.prevBbox.x + this.prevBbox.w / 2, y: this.prevBbox.y + this.prevBbox.h / 2 };
      const dx = center.x - pc.x; const dy = center.y - pc.y;
      const dist = Math.hypot(dx, dy);
      if (dist <= this.config.STABILITY_PX_TOL) this.stableStreak++; else this.stableStreak = 0;
    } else {
      this.stableStreak = 0;
    }
    this.prevBbox = bbox;

    // Crop face from video
    const crop = document.createElement('canvas');
    crop.width = bbox.w; crop.height = bbox.h;
    const cctx = crop.getContext('2d');
    cctx.drawImage(video, bbox.x, bbox.y, bbox.w, bbox.h, 0, 0, bbox.w, bbox.h);

    // Compute head pose (yaw/pitch) from facial transformation matrix if available
    let yawDeg = null, pitchDeg = null;
    try {
      const m = this.lastResult.facialTransformationMatrixes?.[0];
      if (m && m.rows === 4 && m.columns === 4 && Array.isArray(m.data)) {
        const a = m.data; // assume row-major 4x4
        const r00 = a[0], r01 = a[1], r02 = a[2];
        const r10 = a[4], r11 = a[5], r12 = a[6];
        const r20 = a[8], r21 = a[9], r22 = a[10];
        const rad2deg = (r) => r * (180 / Math.PI);
        const pitch = Math.asin(Math.max(-1, Math.min(1, -r20)));
        const yaw = Math.atan2(r21, r22);
        pitchDeg = rad2deg(pitch);
        yawDeg = rad2deg(yaw);
      }
    } catch (e) {
      console.warn('Head pose compute failed', e);
    }

    // Attribute inference
    let hasMask = false, hasGlasses = false, hasSun = false;
    if (this.attrSvc && this.attrSvc.session) {
      try {
        const out = await this.attrSvc.infer(crop);
        const probs = out?.probs || {};
        this.lastAttrProbs = probs;
        hasMask = (probs.mask || 0) > this.config.MASK_MAX_P;
        hasGlasses = (probs.glasses || 0) > this.config.GLASSES_MAX_P;
        hasSun = (probs.sunglasses || 0) > this.config.SUNGLASSES_MAX_P;
      } catch (e) {
        console.warn('Attribute inference failed', e);
      }
    }
    // Frontal facing gate: user is looking at camera
    let frontalOK = false;
    if (yawDeg !== null && pitchDeg !== null) {
      frontalOK = Math.abs(yawDeg) <= this.config.YAW_MAX_DEG && Math.abs(pitchDeg) <= this.config.PITCH_MAX_DEG;
    } else {
      // Fallback heuristic: bbox center near frame center
      const cx = w / 2, cy = h / 2;
      const fc = { x: bbox.x + bbox.w / 2, y: bbox.y + bbox.h / 2 };
      frontalOK = (Math.abs(fc.x - cx) < w * 0.1) && (Math.abs(fc.y - cy) < h * 0.1);
    }
    this.frontalOkStreak = frontalOK ? (this.frontalOkStreak + 1) : 0;

    // Attribute gate
    if (hasMask || hasGlasses || hasSun) {
      const msgs = [];
      if (hasMask) msgs.push('mask');
      if (hasGlasses) msgs.push('glasses');
      if (hasSun) msgs.push('sunglasses');
      this.ui.setStatus(`Remove ${msgs.join(', ')} to continue.`);
      return;
    }

    // Decide auto-capture: looking at camera (frontal), attribute-safe, and stable
    const attrSafe = !hasMask && !hasGlasses && !hasSun;
    if (!this.autoCaptureDone && attrSafe && this.frontalOkStreak >= this.config.FRONTAL_FRAMES_REQUIRED && this.stableStreak >= this.config.STABLE_FRAMES_REQUIRED) {
      await this.performAutoCapture();
    } else {
      this.updateStatusFrontal(yawDeg, pitchDeg);
    }
  }

  handleNoFaceDetected() {
    this.stableFrames = 0;
    // Reset liveness tracking
    this.blink.handleNoFace();
    this.liveOkStreak = 0;
    this.stableStreak = 0;
    this.prevBbox = null;
    this.ui.setStatus("Face not detected yet. Adjust lighting and positioning.");
  }

  shouldAutoCapture() {
    // Unused in new flow; kept for compatibility
    return false;
  }

  async performAutoCapture() {
    this.autoCaptureArmed = false;
    this.autoCaptureDone = true;

    // Clear timeouts
    this.clearTimeouts();

    this.ui.setStatus("Requirements met. Capturing face...");

    const success = await this.doCapture();
    if (!success) {
      this.ui.setStatus("Auto-capture failed. Press Reset to try again.", true);
      this.autoCaptureDone = false;
    }
  }

  async doCapture() {
    try {
      if (!this.lastResult?.faceLandmarks?.length) {
        this.ui.setStatus("No landmarks available during capture.", true);
        return false;
      }

      // 1) Take snapshot (raw for embedding, mirrored for storage)
      const rawDataURL = this.ui.takeSnapshot(false);
      const mirroredDataURL = this.ui.takeSnapshot(true);
      if (!rawDataURL || !mirroredDataURL) {
        this.ui.setStatus("Failed to take snapshot.", true);
        return false;
      }

      // Use mirrored snapshot for preview and form submission
      this.ui.setPreviewImage(mirroredDataURL);

      // 2) Prepare face descriptor and embedding (if model loaded)
      const landmarks = this.lastResult.faceLandmarks[0];
      const payload = {
        type: "mediapipe_landmarks_v2",
        landmarks: landmarks.map(p => ({ x: p.x, y: p.y, z: p.z || 0 })),
        attributes: this.lastAttrProbs || {},
        blinkCount: this.blink.blinkCount || 0,
        liveOkStreak: this.liveOkStreak,
        stableStreak: this.stableStreak,
        sessionDuration: Date.now() - this.sessionStartTime,
        timestamp: Date.now()
      };

      this.ui.setDescriptor(payload);

      // Compute embedding via ONNX (ghostfacenet) using snapshot + landmarks
      try {
        if (this.embedder && typeof this.embedder.embedFromDataUrl === 'function') {
          const video = this.ui.getVideoElement();
          const emb = await this.embedder.embedFromDataUrl(
            rawDataURL,
            landmarks,
            video?.videoWidth || this.ui.getCanvasElement().width,
            video?.videoHeight || this.ui.getCanvasElement().height
          );
          if (Array.isArray(emb) && emb.length > 0) {
            this.ui.setEmbedding(emb);
          }
        }
      } catch (err) {
        console.warn("Embedding computation failed, continuing with descriptor only:", err);
      }

      // 3) Switch to preview mode
      this.ui.showPreviewView();
      this.stopCamera();

      this.ui.setStatus(`Your face was captured successfully. If it looks off, press Reset.`);
      // Enable Reset for retake on preview; keep Start disabled
      this.ui.updateButtonStates(true);
      return true;

    } catch (error) {
      console.error("Capture failed:", error);
      this.ui.setStatus("Capture failed. Please try again.", true);
      return false;
    }
  }

  updateStatus() {
    // Status ringkas tanpa kedip
    if (!this.autoCaptureDone && this.liveOkStreak === 0) {
      this.ui.setStatus(`Face the camera. Waiting for liveness & stability...`);
      return;
    }

    // Show timeout warning if armed
    if (this.timeoutWarningShown && !this.autoCaptureDone) {
      const timeLeft = Math.ceil((this.config.AUTO_CAPTURE_TIMEOUT_MS - (Date.now() - this.sessionStartTime)) / 1000);
      if (timeLeft > 0) {
        this.ui.setStatus(`Warning: Timeout in ${timeLeft}s! Stable ${this.stableStreak}/${this.config.STABLE_FRAMES_REQUIRED}`);
        return;
      }
    }
    this.ui.setStatus(`Stable ${this.stableStreak}/${this.config.STABLE_FRAMES_REQUIRED} | Liveness ${this.liveOkStreak}/${this.config.ATTR_OK_FRAMES}`);
  }

  stopCamera() {
    this.running = false;

    this.camera.stopCamera();

    if (this.rafId) {
      cancelAnimationFrame(this.rafId);
      this.rafId = null;
    }

    this.clearTimeouts();

    this.ui.updateButtonStates(false);
    const video = this.ui.getVideoElement();
    if (video) video.srcObject = null;
  }

  async resetCapture() {
    // Clear form data
    this.ui.clearFormData();

    // Reset UI
    this.ui.showLiveView();
    this.ui.updateButtonStates(false);

    // Reset timeout warning
    this.timeoutWarningShown = false;

    this.ui.setStatus("Retrying... turning the camera back on.");

    // Stop current camera and restart
    this.stopCamera();

    // Small delay to ensure cleanup
    setTimeout(async () => {
      await this.startCamera();
    }, 500);
  }

  resetState() {
    this.running = true;
    this.stableFrames = 0;
    this.autoCaptureArmed = true;
    this.autoCaptureDone = false;
    this.lastVideoTime = -1;
    this.lastResult = null;
    this.timeoutWarningShown = false;
    this.blink.reset();
    this.liveOkStreak = 0;
    this.stableStreak = 0;
    this.prevBbox = null;
    this.lastAttrTick = 0;
  }

  setAutoCaptureTimeouts() {
    this.clearTimeouts();

    // Warning timeout
    this.autoWarningHandle = setTimeout(() => {
      if (!this.autoCaptureDone && this.running) {
        this.timeoutWarningShown = true;
        console.log("Auto-capture timeout warning triggered");
      }
    }, this.config.TIMEOUT_WARNING_MS);

    // Final timeout with recovery mechanism
    this.autoTimeoutHandle = setTimeout(() => {
      this.handleAutoCaptureTimeout();
    }, this.config.AUTO_CAPTURE_TIMEOUT_MS);
  }

  handleAutoCaptureTimeout() {
    if (this.autoCaptureDone || !this.running) return;

    console.log("Auto-capture timeout reached");

    this.autoCaptureArmed = false;
    this.currentRetries++;

    if (this.currentRetries < this.maxRetries) {
      // Offer automatic retry
      this.ui.setStatus(
        `Timeout! Retrying automatically (${this.currentRetries}/${this.maxRetries})... ` +
        `Or press Reset to restart manually.`
      );

      // Auto-retry after short delay
      setTimeout(() => {
        if (!this.autoCaptureDone) {
          this.retryCapture();
        }
      }, 2000);

    } else {
      // Max retries reached
      this.ui.setStatus(
        "Repeated timeout! Please press Reset to restart manually. " +
        "Make sure the lighting is sufficient and your face is clearly visible.",
        true
      );
    }
  }

  async retryCapture() {
    try {
      console.log(`Retrying capture attempt ${this.currentRetries}`);

      // Reset state for retry
      this.autoCaptureArmed = true;
      this.autoCaptureDone = false;
      this.stableFrames = 0;
      this.timeoutWarningShown = false;

      // Reset liveness tracking
      this.blink.resetForRetry();
      this.liveOkStreak = 0;
      this.stableStreak = 0;
      this.prevBbox = null;

      // Set new timeouts
      this.setAutoCaptureTimeouts();
      this.sessionStartTime = Date.now();

      this.ui.setStatus("Retry started. Face the camera and hold still...");

    } catch (error) {
      console.error("Retry failed:", error);
      this.ui.setStatus("Retry failed. Press Reset to restart manually.", true);
    }
  }

  clearTimeouts() {
    if (this.autoTimeoutHandle) {
      clearTimeout(this.autoTimeoutHandle);
      this.autoTimeoutHandle = null;
    }
    if (this.autoWarningHandle) {
      clearTimeout(this.autoWarningHandle);
      this.autoWarningHandle = null;
    }
  }

  // New status updater for frontal detection flow
  updateStatusFrontal(yawDeg = null, pitchDeg = null) {
    if (!this.autoCaptureDone) {
      const yawTxt = (yawDeg === null) ? '' : ` | yaw ${Math.round(yawDeg)} deg`;
      const pitchTxt = (pitchDeg === null) ? '' : ` | pitch ${Math.round(pitchDeg)} deg`;
      this.ui.setStatus(`Face the camera directly. Stable ${this.stableStreak}/${this.config.STABLE_FRAMES_REQUIRED} | Frontal ${this.frontalOkStreak}/${this.config.FRONTAL_FRAMES_REQUIRED}${yawTxt}${pitchTxt}`);
    }

    if (this.timeoutWarningShown && !this.autoCaptureDone) {
      const timeLeft = Math.ceil((this.config.AUTO_CAPTURE_TIMEOUT_MS - (Date.now() - this.sessionStartTime)) / 1000);
      if (timeLeft > 0) {
        this.ui.setStatus(`Timeout in ${timeLeft}s! Stable ${this.stableStreak}/${this.config.STABLE_FRAMES_REQUIRED} | Frontal ${this.frontalOkStreak}/${this.config.FRONTAL_FRAMES_REQUIRED}`);
      }
    }
  }

  handleVisibilityChange() {
    if (document.hidden && this.running) {
      console.log("Tab hidden, pausing camera");
      this.running = false;
      this.clearTimeouts(); // Clear timeouts when tab is hidden
    } else if (!document.hidden && this.camera.isActive() && !this.running && !this.autoCaptureDone) {
      console.log("Tab visible, resuming camera");
      this.running = true;
      // Restart timeouts when resuming
      this.setAutoCaptureTimeouts();
      this.predictLoop();
    }
  }

  cleanup() {
    this.stopCamera();
  }
}

// Initialize when DOM is ready
document.addEventListener("DOMContentLoaded", async () => {
  try {
    const controller = new FaceRegisterController();
    await controller.initialize();
  } catch (error) {
    console.error("Failed to initialize face registration:", error);
  }
});
