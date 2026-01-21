// public/js/modules/mediapipeLoader.js
/**
 * MediaPipe library loader with fallback CDNs
 */
export class MediaPipeLoader {
  constructor() {
    this.vision = null;
    this.FaceLandmarker = null;
    this.FilesetResolver = null;
    this.DrawingUtils = null;
    this.landmarker = null;
  }

  // Load MediaPipe library
  async loadMediaPipe() {
    try {
      // Try primary CDN
      this.vision = await import("https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.3");
    } catch (error) {
      console.warn("Primary CDN failed, trying fallback...", error);
      try {
        // Fallback CDN
        this.vision = await import("https://unpkg.com/@mediapipe/tasks-vision@0.10.3");
      } catch (fallbackError) {
        console.error("All CDN imports failed:", fallbackError);
        throw new Error("Failed to load MediaPipe library. Please check your internet connection.");
      }
    }

    // Extract classes from vision module
    const { FaceLandmarker, FilesetResolver, DrawingUtils } = this.vision;
    this.FaceLandmarker = FaceLandmarker;
    this.FilesetResolver = FilesetResolver;
    this.DrawingUtils = DrawingUtils;

    console.log("MediaPipe library loaded successfully");
    return {
      FaceLandmarker: this.FaceLandmarker,
      FilesetResolver: this.FilesetResolver,
      DrawingUtils: this.DrawingUtils
    };
  }

  // Create FaceLandmarker instance
  async createLandmarker(statusCallback = null) {
    if (!this.FilesetResolver || !this.FaceLandmarker) {
      throw new Error("MediaPipe not loaded. Call loadMediaPipe() first.");
    }

    try {
      if (statusCallback) statusCallback("Loading model...");

      const filesetResolver = await this.FilesetResolver.forVisionTasks(
        "https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.3/wasm"
      );

      this.landmarker = await this.FaceLandmarker.createFromOptions(filesetResolver, {
        baseOptions: {
          modelAssetPath: "https://storage.googleapis.com/mediapipe-models/face_landmarker/face_landmarker/float16/1/face_landmarker.task",
          delegate: "GPU",
        },
        runningMode: "VIDEO",
        numFaces: 1,
        outputFaceBlendshapes: false,
        outputFacialTransformationMatrixes: true,
      });

      if (statusCallback) statusCallback('Model loaded. Click "Start Camera".');

      console.log("FaceLandmarker created successfully");
      return this.landmarker;

    } catch (error) {
      console.error("Failed to create landmarker:", error);
      if (statusCallback) statusCallback("Failed to load the MediaPipe model. Try refreshing the page.", true);
      throw error;
    }
  }

  // Get the landmarker instance
  getLandmarker() {
    return this.landmarker;
  }

  // Get DrawingUtils class
  getDrawingUtils() {
    return this.DrawingUtils;
  }

  // Check if MediaPipe is loaded
  isLoaded() {
    return this.vision !== null && this.FaceLandmarker !== null;
  }

  // Static method for backward compatibility
  static async create() {
    const loader = new MediaPipeLoader();
    await loader.loadMediaPipe();
    return loader;
  }

  // Backward-compatible static loader (used by face_register.js)
  static async loadVision() {
    // Mirror logic from instance loadMediaPipe()
    let vision;
    try {
      vision = await import("https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.3");
    } catch (error) {
      console.warn("Primary CDN failed, trying fallback...", error);
      try {
        vision = await import("https://unpkg.com/@mediapipe/tasks-vision@0.10.3");
      } catch (fallbackError) {
        console.error("All CDN imports failed:", fallbackError);
        throw new Error("Failed to load MediaPipe library. Please check your internet connection.");
      }
    }

    console.log("MediaPipe library loaded successfully");
    return vision; // Contains { FaceLandmarker, FilesetResolver, DrawingUtils }
  }

  // Backward-compatible static landmarker creator
  static async createLandmarker(vision, statusCallback = null) {
    if (!vision || !vision.FilesetResolver || !vision.FaceLandmarker) {
      throw new Error("MediaPipe not loaded. Call loadVision() first.");
    }

    try {
      if (statusCallback) statusCallback("Loading model...");

      const filesetResolver = await vision.FilesetResolver.forVisionTasks(
        "https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.3/wasm"
      );

      const landmarker = await vision.FaceLandmarker.createFromOptions(filesetResolver, {
        baseOptions: {
          modelAssetPath: "https://storage.googleapis.com/mediapipe-models/face_landmarker/face_landmarker/float16/1/face_landmarker.task",
          delegate: "GPU",
        },
        runningMode: "VIDEO",
        numFaces: 1,
        outputFaceBlendshapes: false,
        outputFacialTransformationMatrixes: true,
      });

      if (statusCallback) statusCallback('Model loaded. Click "Start Camera".');
      console.log("FaceLandmarker created successfully");
      return landmarker;
    } catch (error) {
      console.error("Failed to create landmarker:", error);
      if (statusCallback) statusCallback("Failed to load the MediaPipe model. Try refreshing the page.", true);
      throw error;
    }
  }
}
