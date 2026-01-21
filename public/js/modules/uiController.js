// public/js/modules/uiController.js
/**
 * UI state management and DOM manipulation
 */
export class UIController {
  constructor() {
    this.elements = this.initializeElements();
    this.onPageUnloadHandler = null;
    this.onVisibilityChangeHandler = null;
    this.setupEventListeners();
  }

  initializeElements() {
    const elements = {
      video: document.getElementById("face-video"),
      canvas: document.getElementById("face-canvas"),
      liveWrap: document.getElementById("face-live-wrap"),
      previewWrap: document.getElementById("face-preview-wrap"),
      previewImg: document.getElementById("face-preview"),
      statusEl: document.getElementById("face-status"),
      btnStart: document.getElementById("btn-start-camera"),
      btnReset: document.getElementById("btn-reset"),
      descriptorInput: document.getElementById("face_descriptor"),
      embeddingInput: document.getElementById("face_embedding"),
      snapshotInput: document.getElementById("face_snapshot"),
      form: document.getElementById("register-form")
    };

    // Validate critical elements
    const required = ['video', 'canvas', 'statusEl', 'btnStart', 'btnReset', 'form'];
    for (const key of required) {
      if (!elements[key]) {
        throw new Error(`Required DOM element not found: ${key}`);
      }
    }

    // Mirror the live feed for user friendliness; preview uses mirrored data
    if (elements.video) elements.video.style.transform = "scaleX(-1)";
    if (elements.canvas) elements.canvas.style.transform = "scaleX(-1)";
    if (elements.previewImg) elements.previewImg.style.transform = "none";

    return elements;
  }

  setupEventListeners() {
    // Form validation
    if (this.elements.form) {
      this.elements.form.addEventListener("submit", (e) => {
        if (!this.validateForm()) {
          e.preventDefault();
          return false;
        }
        return true;
      });
    }

    // Cleanup on page unload
    window.addEventListener("beforeunload", () => {
      if (this.onPageUnloadHandler) {
        this.onPageUnloadHandler();
      }
    });

    // Handle visibility change (tab switch) - matching face_register.js logic
    document.addEventListener("visibilitychange", () => {
      if (this.onVisibilityChangeHandler) {
        this.onVisibilityChangeHandler(document.hidden);
      }
    });

    // Error boundary for MediaPipe errors
    window.addEventListener("error", (event) => {
      if (event.error && event.error.message.includes("mediapipe")) {
        console.error("MediaPipe error caught:", event.error);
        this.setStatus("An error occurred in the face detection system.", true);
      }
    });
  }

  show(element) {
    if (element) element.classList.remove("hidden");
  }

  hide(element) {
    if (element) element.classList.add("hidden");
  }

  setStatus(msg, isError = false) {
    if (this.elements.statusEl) {
      this.elements.statusEl.textContent = msg;
      this.elements.statusEl.style.color = isError ? "red" : "";
    }
    console.log("[mediapipe]", msg);
  }

  updateButtonStates(cameraActive) {
    this.elements.btnStart.disabled = cameraActive;
    this.elements.btnReset.disabled = !cameraActive;
  }

  showLiveView() {
    this.hide(this.elements.previewWrap);
    this.show(this.elements.liveWrap);
  }

  showPreviewView() {
    this.hide(this.elements.liveWrap);
    this.show(this.elements.previewWrap);
  }

  clearFormData() {
    if (this.elements.descriptorInput) this.elements.descriptorInput.value = "";
    if (this.elements.snapshotInput) this.elements.snapshotInput.value = "";
    if (this.elements.previewImg) this.elements.previewImg.src = "";
  }

  setupVideo(stream) {
    const video = this.elements.video;
    video.srcObject = stream;
    video.setAttribute("playsinline", "");
    video.muted = true;

    return new Promise((resolve, reject) => {
      const onVideoLoaded = () => {
        try {
          video.play();

          // Set canvas dimensions
          const videoWidth = video.videoWidth || 640;
          const videoHeight = video.videoHeight || 480;
          this.elements.canvas.width = videoWidth;
          this.elements.canvas.height = videoHeight;

          resolve({ width: videoWidth, height: videoHeight });
        } catch (error) {
          console.error("Video play failed:", error);
          reject(error);
        }
      };

      if (video.readyState >= 2) {
        onVideoLoaded();
      } else {
        video.addEventListener("loadeddata", onVideoLoaded, { once: true });
      }
    });
  }

  takeSnapshot(mirror = false) {
    try {
      const video = this.elements.video;
      const snapCanvas = document.createElement("canvas");
      const videoWidth = video.videoWidth || 640;
      const videoHeight = video.videoHeight || 480;

      snapCanvas.width = videoWidth;
      snapCanvas.height = videoHeight;

      const ctx = snapCanvas.getContext("2d");
      if (mirror) {
        ctx.translate(videoWidth, 0);
        ctx.scale(-1, 1);
      }
      ctx.drawImage(video, 0, 0, videoWidth, videoHeight);

      return snapCanvas.toDataURL("image/jpeg", 0.92);
    } catch (error) {
      console.error("Snapshot failed:", error);
      return null;
    }
  }

  setPreviewImage(dataURL) {
    if (this.elements.previewImg) {
      this.elements.previewImg.src = dataURL;
    }
    if (this.elements.snapshotInput) {
      this.elements.snapshotInput.value = dataURL;
    }
  }

  setDescriptor(descriptorData) {
    if (this.elements.descriptorInput) {
      this.elements.descriptorInput.value = JSON.stringify(descriptorData);
    }
  }

  setEmbedding(embeddingArray) {
    if (this.elements.embeddingInput && Array.isArray(embeddingArray)) {
      this.elements.embeddingInput.value = JSON.stringify(embeddingArray);
    }
  }

  validateForm() {
    if (!this.elements.descriptorInput?.value) {
      this.setStatus("Please capture your face (pass liveness) before registering.", true);

      // Scroll to face register section
      const faceSection = document.querySelector('[name="face_descriptor"]')?.closest('.mt-8');
      if (faceSection) {
        faceSection.scrollIntoView({ behavior: "smooth", block: "center" });
      }

      return false;
    }

    // Validate other required fields
    const requiredFields = this.elements.form.querySelectorAll('[required]');
    for (const field of requiredFields) {
      if (!field.value.trim()) {
        this.setStatus(`Field ${field.name} is required.`, true);
        field.focus();
        return false;
      }
    }

    return true;
  }

  // Method to set handlers from main controller
  setPageUnloadHandler(handler) {
    this.onPageUnloadHandler = handler;
  }

  setVisibilityChangeHandler(handler) {
    this.onVisibilityChangeHandler = handler;
  }

  // Camera control methods
  cleanupVideo() {
    if (this.elements.video) {
      this.elements.video.srcObject = null;
    }
  }

  // Canvas operations
  clearCanvas() {
    const ctx = this.getCanvasContext();
    if (ctx) {
      ctx.clearRect(0, 0, this.elements.canvas.width, this.elements.canvas.height);
    }
  }

  // Getters
  getVideoElement() {
    return this.elements.video;
  }

  getCanvasElement() {
    return this.elements.canvas;
  }

  getCanvasContext() {
    return this.elements.canvas?.getContext("2d");
  }

  // Event listeners setup for buttons (called from main controller)
  setStartButtonHandler(handler) {
    this.elements.btnStart.addEventListener("click", async () => {
      this.elements.btnStart.disabled = true;
      try {
        await handler();
      } catch (error) {
        this.elements.btnStart.disabled = false;
        throw error;
      }
    });
  }

  setResetButtonHandler(handler) {
    this.elements.btnReset.addEventListener("click", async () => {
      // Delegate reset flow to controller; just prevent double clicks
      this.elements.btnReset.disabled = true;
      try {
        await handler();
      } catch (error) {
        console.error("Reset handler failed:", error);
        this.setStatus("Failed to reset. Try refreshing the page.", true);
        // In case controller didn't re-enable start button
        this.elements.btnStart.disabled = false;
      }
    });
  }

  // Additional utility methods that might be useful
  isSecureContext() {
    return window.isSecureContext || location.protocol === "https:" ||
           ["localhost", "127.0.0.1", "::1"].includes(location.hostname);
  }

  // Initialize with default status message
  initialize() {
    this.setStatus('Click "Start Camera" to begin face registration.');
    console.log("UI Controller initialized");
  }
}
