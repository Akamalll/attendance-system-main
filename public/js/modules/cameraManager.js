// public/js/modules/cameraManager.js
/**
 * Camera access and management utilities
 */
export class CameraManager {
  constructor() {
    this.stream = null;
    this.video = null;
    this.isRunning = false;
    this.rafId = null;
    this.timeoutHandles = new Set();
  }

  /**
   * Check if the current context supports getUserMedia
   */
  isSecureContext() {
    return window.isSecureContext || location.protocol === "https:" ||
           ["localhost", "127.0.0.1", "::1"].includes(location.hostname);
  }

  /**
   * Convert getUserMedia errors to user-friendly messages
   */
  static humanizeGetUserMediaError(err) {
    if (!err) return "Unknown camera error";

    const name = err.name || err.code || "";
    switch (name) {
      case "NotAllowedError":
      case "PermissionDeniedError":
        return "Camera permission denied. Allow camera access in the browser and refresh the page.";
      case "NotFoundError":
      case "DevicesNotFoundError":
        return "Camera not found. Make sure the device has an active camera.";
      case "OverconstrainedError":
      case "ConstraintNotSatisfiedError":
        return "Camera does not support the requested resolution. Try another device.";
      case "NotSupportedError":
        return "Browser does not support camera access.";
      case "NotReadableError":
        return "Camera is in use by another application or unavailable.";
      case "AbortError":
        return "Camera access was aborted.";
      default:
        return `Failed to access camera: ${name || "Unknown error"}`;
    }
  }

  /**
   * Get camera stream with fallback constraints
   */
  async getCameraStreamWithFallback() {
    const constraints = [
      {
        video: {
          facingMode: { ideal: "user" },
          width: { ideal: 640, max: 1280 },
          height: { ideal: 480, max: 720 },
          frameRate: { ideal: 30, min: 15 }
        },
        audio: false
      },
      { video: { facingMode: "user" }, audio: false },
      { video: { width: 640, height: 480 }, audio: false },
      { video: true, audio: false },
    ];

    let lastError;
    for (const constraint of constraints) {
      try {
        const stream = await navigator.mediaDevices.getUserMedia(constraint);
        console.log("Camera stream acquired with constraint:", constraint);
        this.stream = stream;
        return stream;
      } catch (error) {
        console.warn("Camera constraint failed:", constraint, error);
        lastError = error;
      }
    }
    throw lastError;
  }

  /**
   * Start camera and attach to video element
   */
  async startCamera(videoElement, statusCallback = null) {
    try {
      if (!this.isSecureContext()) {
        const error = "getUserMedia requires HTTPS or localhost. Run on https:// or via php artisan serve.";
        if (statusCallback) statusCallback(error, true);
        throw new Error(error);
      }

      if (!navigator.mediaDevices?.getUserMedia) {
        const error = "Browser does not support camera access.";
        if (statusCallback) statusCallback(error, true);
        throw new Error(error);
      }

      if (statusCallback) statusCallback("Activating camera...");

      // Get camera stream
      const stream = await this.getCameraStreamWithFallback();

      // Hint to camera for continuous focus/exposure/white-balance where supported
      try {
        const track = stream.getVideoTracks && stream.getVideoTracks()[0];
        if (track && typeof track.getCapabilities === 'function' && typeof track.applyConstraints === 'function') {
          const caps = track.getCapabilities();
          const advanced = [];
          if (caps.focusMode && caps.focusMode.length) advanced.push({ focusMode: (caps.focusMode.includes('continuous') ? 'continuous' : caps.focusMode[0]) });
          if (caps.exposureMode && caps.exposureMode.length) advanced.push({ exposureMode: (caps.exposureMode.includes('continuous') ? 'continuous' : caps.exposureMode[0]) });
          if (caps.whiteBalanceMode && caps.whiteBalanceMode.length) advanced.push({ whiteBalanceMode: (caps.whiteBalanceMode.includes('continuous') ? 'continuous' : caps.whiteBalanceMode[0]) });
          if (advanced.length) {
            await track.applyConstraints({ advanced });
            console.log('Applied camera advanced constraints:', advanced);
          }
        }
      } catch (e) {
        console.warn('Camera advanced constraints not applied:', e?.message || e);
      }

      // Set up video element
      this.video = videoElement;
      this.video.srcObject = stream;
      this.video.setAttribute("playsinline", "");
      this.video.muted = true;

      // Respect existing CSS transform (do not override mirroring)

      this.isRunning = true;

      return new Promise((resolve, reject) => {
        const onVideoLoaded = () => {
          try {
            this.video.play();
            if (statusCallback) statusCallback("Camera activated successfully.");
            resolve(stream);
          } catch (error) {
            console.error("Video play failed:", error);
            const errorMsg = "Failed to play camera video.";
            if (statusCallback) statusCallback(errorMsg, true);
            reject(new Error(errorMsg));
          }
        };

        if (this.video.readyState >= 2) {
          onVideoLoaded();
        } else {
          this.video.addEventListener("loadeddata", onVideoLoaded, { once: true });
        }
      });

    } catch (error) {
      console.error("Camera start failed:", error);
      const errorMsg = CameraManager.humanizeGetUserMediaError(error);
      if (statusCallback) statusCallback(errorMsg, true);
      throw error;
    }
  }

  /**
   * Stop camera and cleanup resources
   */
  stopCamera() {
    this.isRunning = false;

    // Stop camera tracks
    if (this.stream) {
      this.stream.getTracks().forEach(track => {
        track.stop();
        console.log("Camera track stopped:", track.kind);
      });
      this.stream = null;
    }

    // Cancel animation frame if exists
    if (this.rafId) {
      cancelAnimationFrame(this.rafId);
      this.rafId = null;
    }

    // Clear all timeout handles
    this.timeoutHandles.forEach(handle => clearTimeout(handle));
    this.timeoutHandles.clear();

    // Clear video source
    if (this.video) {
      this.video.srcObject = null;
    }

    console.log("Camera stopped and resources cleaned up");
  }

  /**
   * Set animation frame ID for cleanup
   */
  setRafId(rafId) {
    this.rafId = rafId;
  }

  /**
   * Add timeout handle for cleanup
   */
  addTimeoutHandle(handle) {
    this.timeoutHandles.add(handle);
  }

  /**
   * Remove timeout handle
   */
  removeTimeoutHandle(handle) {
    this.timeoutHandles.delete(handle);
  }

  /**
   * Check if camera is currently active
   */
  isActive() {
    return this.stream !== null && this.isRunning;
  }

  /**
   * Get current stream
   */
  getStream() {
    return this.stream;
  }

  /**
   * Get video element
   */
  getVideo() {
    return this.video;
  }

  /**
   * Get video dimensions
   */
  getVideoDimensions() {
    if (!this.video) return { width: 640, height: 480 };

    return {
      width: this.video.videoWidth || 640,
      height: this.video.videoHeight || 480
    };
  }

  /**
   * Take a snapshot from the current video stream
   */
  takeSnapshot(quality = 0.92) {
    if (!this.video || !this.isActive()) {
      throw new Error("Camera not active or video not available");
    }

    try {
      const canvas = document.createElement("canvas");
      const { width, height } = this.getVideoDimensions();

      canvas.width = width;
      canvas.height = height;

      const ctx = canvas.getContext("2d");
      ctx.drawImage(this.video, 0, 0, width, height);

      return canvas.toDataURL("image/jpeg", quality);
    } catch (error) {
      console.error("Snapshot failed:", error);
      throw new Error("Failed to take snapshot");
    }
  }

  /**
   * Setup camera with common settings
   */
  async setupCamera(videoElement, canvasElement = null, statusCallback = null) {
    await this.startCamera(videoElement, statusCallback);

    // Setup canvas if provided
    if (canvasElement) {
      const { width, height } = this.getVideoDimensions();
      canvasElement.width = width;
      canvasElement.height = height;
      // Respect existing CSS transform (do not override mirroring)
    }

    return {
      stream: this.stream,
      video: this.video,
      dimensions: this.getVideoDimensions()
    };
  }

  /**
   * Cleanup method for page unload
   */
  cleanup() {
    this.stopCamera();
  }
}
