// public/js/modules/embeddingService.js
// Simple ONNX embedding service for ghostfacenet.onnx (InsightFace-like)
export class EmbeddingService {
  constructor(modelUrl = "/models/ghostfacenet.onnx") {
    this.modelUrl = modelUrl;
    this.session = null;
    this.inputName = null;
    this.outputName = null;
  }

  async load(statusCallback = null) {
    if (!window.ort || !ort.InferenceSession) {
      throw new Error("ONNX Runtime Web (ort) not found. Ensure ort.min.js is loaded.");
    }
    try {
      if (statusCallback) statusCallback("Loading embedding model...");
      // Performance hints and correct wasm assets path
      try {
        // Threads only if crossOriginIsolated; else 1
        ort.env.wasm.numThreads = (self?.crossOriginIsolated ? Math.max(2, Math.min(4, (navigator.hardwareConcurrency || 4))) : 1);
        // SIMD may be auto-detected; keep true — on unsupported env it is ignored
        ort.env.wasm.simd = true;
        // Resolve wasmPaths based on actual script URL to avoid version mismatch
        if (!ort.env.wasm.wasmPaths) {
          const script = Array.from(document.scripts || []).find(s => /onnxruntime-web|ort(\.min)?\.js/.test(s.src || ''));
          if (script && script.src) {
            const base = script.src.replace(/[^\/]+$/, '');
            ort.env.wasm.wasmPaths = base; // e.g., https://cdn.jsdelivr.net/npm/onnxruntime-web/dist/
          }
        }
      } catch(_) {}

      // Always try WASM first (most reliable), then WebGL/WebGPU, then auto
      const opts = { graphOptimizationLevel: 'all' };
      let lastErr;
      const tryCreate = async (providers) => {
        try {
          const ep = providers ? { ...opts, executionProviders: providers } : opts;
          return await ort.InferenceSession.create(this.modelUrl, ep);
        } catch (e) { lastErr = e; return null; }
      };
      this.session = await tryCreate(['wasm']) ||
                     await tryCreate(['webgl']) ||
                     await tryCreate(['webgpu']) ||
                     await tryCreate(null);
      if (!this.session) {
        throw lastErr || new Error('No available ONNX Runtime Web backend');
      }
      // Resolve dynamic input/output names if available
      if (Array.isArray(this.session.inputNames) && this.session.inputNames.length > 0) {
        this.inputName = this.session.inputNames[0];
      } else {
        this.inputName = "data"; // common default
      }
      if (Array.isArray(this.session.outputNames) && this.session.outputNames.length > 0) {
        this.outputName = this.session.outputNames[0];
      } else {
        this.outputName = null; // use first key of result later
      }
      if (statusCallback) statusCallback("Embedding model ready.");
    } catch (err) {
      console.error("Failed to load ONNX model:", err);
      if (statusCallback) statusCallback("Failed to load embedding model.", true);
      throw err;
    }
  }

  // A subset of MediaPipe Face Mesh indices outlining the face oval
  static FACE_OVAL_INDICES = [
    10, 338, 297, 332, 284, 251, 389, 356, 454, 323,
    361, 288, 397, 365, 379, 378, 400, 377, 152, 148,
    176, 149, 150, 136, 172, 58, 132, 93, 234, 127,
    162, 21, 54, 103, 67, 109
  ];

  // Eye landmark indices (MediaPipe Face Mesh) used to compute eye centers
  static LEFT_EYE_INDICES = [33, 133, 159, 158, 157, 173, 144, 145, 153, 154];
  static RIGHT_EYE_INDICES = [362, 263, 386, 385, 384, 398, 374, 373, 380, 381];

  // Compute a padded square bbox from normalized landmarks (focus on face oval)
  static computeBbox(landmarks, width, height, scale = 1.3, indices = EmbeddingService.FACE_OVAL_INDICES) {
    if (!landmarks || !landmarks.length) return { x: 0, y: 0, w: width, h: height };

    const useIdx = Array.isArray(indices) && indices.length
      ? indices.filter(i => i >= 0 && i < landmarks.length)
      : null;

    let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
    const iter = useIdx ? useIdx.map(i => landmarks[i]) : landmarks;
    for (const p of iter) {
      const x = p.x * width;
      const y = p.y * height;
      if (x < minX) minX = x;
      if (y < minY) minY = y;
      if (x > maxX) maxX = x;
      if (y > maxY) maxY = y;
    }
    if (!isFinite(minX) || !isFinite(minY) || !isFinite(maxX) || !isFinite(maxY)) {
      return { x: 0, y: 0, w: width, h: height };
    }
    const cx = (minX + maxX) / 2;
    const cy = (minY + maxY) / 2;
    const half = (Math.max(maxX - minX, maxY - minY) / 2) * scale;
    let size = Math.max(32, Math.ceil(half * 2)); // enforce a sane minimum size
    // Make square fit within image bounds by adjusting x,y and size
    let x = Math.round(cx - size / 2);
    let y = Math.round(cy - size / 2);
    if (x < 0) x = 0;
    if (y < 0) y = 0;
    if (x + size > width) size = width - x;
    if (y + size > height) size = height - y;
    size = Math.max(32, Math.min(size, Math.min(width, height))); // final clamp
    return { x, y, w: size, h: size };
  }

  static averageEyeCenter(landmarks, width, height, indices) {
    if (!landmarks || !indices || !indices.length) return null;
    let sx = 0, sy = 0, n = 0;
    for (const idx of indices) {
      const p = landmarks[idx];
      if (!p) continue;
      sx += p.x * width;
      sy += p.y * height;
      n++;
    }
    if (!n) return null;
    return { x: sx / n, y: sy / n };
  }

  static rotatePoint(x, y, cx, cy, theta) {
    const dx = x - cx;
    const dy = y - cy;
    const cos = Math.cos(theta);
    const sin = Math.sin(theta);
    return { x: cx + dx * cos - dy * sin, y: cy + dx * sin + dy * cos };
  }

  // Preprocess canvas to Float32 [1,112,112,3] (NHWC) normalized to [-1,1] for GhostFaceNet
  static toTensorFromCanvas(canvas) {
    const target = document.createElement("canvas");
    target.width = 112;
    target.height = 112;
    const tctx = target.getContext("2d");
    tctx.drawImage(canvas, 0, 0, target.width, target.height);
    const { data, width, height } = tctx.getImageData(0, 0, target.width, target.height);
    const nhwc = new Float32Array(1 * height * width * 3);
    for (let y = 0; y < height; y++) {
      for (let x = 0; x < width; x++) {
        const src = (y * width + x) * 4;
        const dst = (y * width + x) * 3;
        const r = data[src];
        const g = data[src + 1];
        const b = data[src + 2];
        // Normalize to [-1,1] per channel
        nhwc[dst + 0] = r / 127.5 - 1.0;
        nhwc[dst + 1] = g / 127.5 - 1.0;
        nhwc[dst + 2] = b / 127.5 - 1.0;
      }
    }
    const tensor = new ort.Tensor("float32", nhwc, [1, height, width, 3]);
    return tensor;
  }

  async embedFromDataUrl(dataUrl, landmarks, frameWidth, frameHeight) {
    if (!this.session) throw new Error("Embedding model not loaded");

    // Load image
    const img = await new Promise((resolve, reject) => {
      const image = new Image();
      image.onload = () => resolve(image);
      image.onerror = reject;
      image.src = dataUrl;
    });

    // Prepare base canvas
    const width = frameWidth || img.width;
    const height = frameHeight || img.height;
    const baseCanvas = document.createElement("canvas");
    baseCanvas.width = width;
    baseCanvas.height = height;

    // Determine eye-based rotation angle
    let angle = 0;
    try {
      const leftEye = EmbeddingService.averageEyeCenter(landmarks, width, height, EmbeddingService.LEFT_EYE_INDICES);
      const rightEye = EmbeddingService.averageEyeCenter(landmarks, width, height, EmbeddingService.RIGHT_EYE_INDICES);
      if (leftEye && rightEye) {
        angle = Math.atan2(rightEye.y - leftEye.y, rightEye.x - leftEye.x);
      }
    } catch (_) {}

    // Draw rotated image onto a rotated canvas (around image center)
    const rotCanvas = document.createElement("canvas");
    rotCanvas.width = width;
    rotCanvas.height = height;
    const rctx = rotCanvas.getContext("2d");
    rctx.translate(width / 2, height / 2);
    rctx.rotate(-angle);
    rctx.drawImage(img, -width / 2, -height / 2, width, height);

    // Rotate landmarks to match rotated canvas coordinates (around center)
    const cx = width / 2, cy = height / 2;
    const rotatedLandmarks = landmarks.map(p => {
      const px = p.x * width;
      const py = p.y * height;
      const rp = EmbeddingService.rotatePoint(px, py, cx, cy, -angle);
      return { x: rp.x / width, y: rp.y / height };
    });

    // Compute bbox on rotated landmarks
    const bbox = EmbeddingService.computeBbox(rotatedLandmarks, width, height);

    // Crop from rotated canvas
    const cropCanvas = document.createElement("canvas");
    cropCanvas.width = bbox.w;
    cropCanvas.height = bbox.h;
    const cropCtx = cropCanvas.getContext("2d");
    cropCtx.drawImage(rotCanvas, bbox.x, bbox.y, bbox.w, bbox.h, 0, 0, bbox.w, bbox.h);

    // Prepare tensor
    const inputTensor = EmbeddingService.toTensorFromCanvas(cropCanvas);
    const feeds = {};
    feeds[this.inputName] = inputTensor;

    const results = await this.session.run(feeds);
    const outName = this.outputName || Object.keys(results)[0];
    const output = results[outName];
    // Ensure flat array JSON serializable
    const arr = Array.from(output.data);
    return arr;
  }

  // Faster path: get embedding directly from a video/canvas frame without dataURL roundtrip
  async embedFromVideo(videoEl, landmarks) {
    if (!this.session) throw new Error('Embedding model not loaded');
    const width = videoEl.videoWidth || videoEl.width || 640;
    const height = videoEl.videoHeight || videoEl.height || 480;
    // Draw the current frame once
    const base = document.createElement('canvas');
    base.width = width; base.height = height;
    const bctx = base.getContext('2d');
    bctx.drawImage(videoEl, 0, 0, width, height);
    // Compute bbox and crop
    const bbox = EmbeddingService.computeBbox(landmarks, width, height);
    const crop = document.createElement('canvas');
    crop.width = bbox.w; crop.height = bbox.h;
    const cctx = crop.getContext('2d');
    cctx.drawImage(base, bbox.x, bbox.y, bbox.w, bbox.h, 0, 0, bbox.w, bbox.h);
    return this.embedFromCanvas(crop);
  }

  // Run embedding on an already-cropped face canvas
  async embedFromCanvas(canvas) {
    if (!this.session) throw new Error('Embedding model not loaded');
    const inputTensor = EmbeddingService.toTensorFromCanvas(canvas);
    const feeds = {}; feeds[this.inputName] = inputTensor;
    const results = await this.session.run(feeds);
    const outName = this.outputName || Object.keys(results)[0];
    const out = results[outName];
    return out.data;
  }
}
