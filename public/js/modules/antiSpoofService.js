// public/js/modules/antiSpoofService.js
// Liveness (anti-spoof) service using Faceplugin fr_liveness.onnx model.
// Returns { live: boolean, score: number, probs: number[] } where probs ~ softmax logits.
export class AntiSpoofService {
  constructor(modelUrl = "/models/fr_liveness.onnx", options = {}) {
    this.modelUrl = modelUrl;
    this.session = null;
    this.inputName = 'input';
    this.inputSize = 128;
    this.outputNames = [];
    // Configurable mapping and preprocessing
    // Default class order for output probs: [spoof, real, unknown]
    this.classIndex = options.classIndex ?? { spoof: 0, real: 1, unknown: 2 }; // change indices if your model differs
    this.threshold = typeof options.threshold === 'number' ? options.threshold : 0.5; // decision threshold on real (live)
    this.channelOrder = options.channelOrder ?? 'BGR'; // 'BGR' (OpenCV default) or 'RGB'
    this.mean = options.mean ?? [0, 0, 0];
    this.scale = options.scale ?? [1, 1, 1];
    // Focus warmup delay
    this.focusDelayMs = typeof options.focusDelayMs === 'number' ? options.focusDelayMs : 600;
    this._focusReadyAt = 0;
    // Cached offscreen canvas
    this._tmpCanvas = null;
    this._tmpCtx = null;
  }

  async load(statusCallback = null) {
    if (!window.ort || !ort.InferenceSession) {
      throw new Error("ONNX Runtime Web (ort) not found. Ensure ort.min.js is loaded.");
    }
    if (!this.modelUrl) return;
    try {
      statusCallback && statusCallback("Loading liveness model...");
      let lastErr;
      const tryCreate = async (providers) => {
        try {
          const opts = providers ? { executionProviders: providers, graphOptimizationLevel: 'all' } : { graphOptimizationLevel: 'all' };
          return await ort.InferenceSession.create(this.modelUrl, opts);
        } catch(e) { lastErr = e; return null; }
      };
      // Prefer WebGL then WASM, then default
      this.session = await tryCreate(['webgl']) || await tryCreate(['wasm']) || await tryCreate(null);
      if (!this.session) throw lastErr || new Error('Failed to create ORT session');
      // Resolve input/output names if available
      try {
        const ins = this.session.inputNames; if (Array.isArray(ins) && ins.length) this.inputName = ins[0];
        const outs = this.session.outputNames; if (Array.isArray(outs)) this.outputNames = outs;
      } catch(_) {}
      // Warmup run once to stabilize first inference latency
      try {
        const warm = new ort.Tensor('float32', new Float32Array(1 * 3 * this.inputSize * this.inputSize), [1, 3, this.inputSize, this.inputSize]);
        await this.session.run({ [this.inputName]: warm });
      } catch(_) {}
      statusCallback && statusCallback("Liveness model ready.");
      // Arm focus warmup window starting now
      this._focusReadyAt = Date.now() + this.focusDelayMs;
    } catch (err) {
      console.warn('Liveness model failed to load', err);
      this.session = null;
      statusCallback && statusCallback("Failed to load liveness model.", true);
    }
  }

  async _ensureFocusDelay() {
    const now = Date.now();
    const until = this._focusReadyAt || 0;
    if (until > now) {
      await new Promise(r => setTimeout(r, until - now));
      this._focusReadyAt = 0; // only delay once
    }
  }

  toTensorFromCanvas(canvas) {
    const S = this.inputSize;
    if (!this._tmpCanvas) {
      this._tmpCanvas = document.createElement('canvas');
      this._tmpCanvas.width = S; this._tmpCanvas.height = S;
      this._tmpCtx = this._tmpCanvas.getContext('2d', { willReadFrequently: true });
    }
    const ctx = this._tmpCtx;
    ctx.drawImage(canvas, 0, 0, S, S);
    const { data, width, height } = ctx.getImageData(0, 0, S, S);
    const chw = new Float32Array(3 * width * height);
    const stride = width * height;
    const useRGB = String(this.channelOrder).toUpperCase() === 'RGB';
    for (let y = 0; y < height; y++) {
      for (let x = 0; x < width; x++) {
        const idx = (y * width + x) * 4;
        const r = (data[idx]   - this.mean[0]) / this.scale[0];
        const g = (data[idx+1] - this.mean[1]) / this.scale[1];
        const b = (data[idx+2] - this.mean[2]) / this.scale[2];
        const o = y * width + x;
        if (useRGB) {
          // R, G, B
          chw[0 * stride + o] = r;
          chw[1 * stride + o] = g;
          chw[2 * stride + o] = b;
        } else {
          // B, G, R
          chw[0 * stride + o] = b;
          chw[1 * stride + o] = g;
          chw[2 * stride + o] = r;
        }
      }
    }
    return new ort.Tensor('float32', chw, [1, 3, height, width]);
  }

  softmax(arr) {
    const m = Math.max(...arr);
    const exps = arr.map(v => Math.exp(v - m));
    const sum = exps.reduce((a,b)=>a+b, 0) || 1;
    return exps.map(e => e / sum);
  }

  parseOutputs(results) {
    const outName = this.outputNames?.[0] || 'output';
    const tensor = results['output'] || results[outName];
    if (!tensor || !tensor.data) return { live: null, probs: [] };
    const logits = Array.from(tensor.data);
    const probs = this.softmax(logits);
    const idx = this.classIndex || {};
    const pReal = typeof idx.real === 'number' ? (probs[idx.real] ?? 0) : (probs[0] ?? 0);
    const pSpoof = typeof idx.spoof === 'number' ? (probs[idx.spoof] ?? null) : null;
    const pUnknown = typeof idx.unknown === 'number' ? (probs[idx.unknown] ?? null) : null;
    // Argmax label decides the class (do not threshold the score for decision)
    let labelIdx = 0; for (let i = 1; i < probs.length; i++) if (probs[i] > probs[labelIdx]) labelIdx = i;
    const label = (labelIdx === idx.real) ? 'real' : (labelIdx === idx.spoof) ? 'spoof' : 'unknown';
    const live = (label === 'real');
    // Keep score/probs for UI, but decision uses argmax only
    return { live, label, score: pReal, probs, classes: { real: pReal, spoof: pSpoof, unknown: pUnknown } };
  }

  // Run liveness check on a cropped face canvas
  async check(cropCanvas) {
    if (!this.session) return { live: null, score: null, probs: [] };
    // Allow camera to focus before the first liveness inference
    await this._ensureFocusDelay();
    const input = this.toTensorFromCanvas(cropCanvas);
    const feeds = {}; feeds[this.inputName] = input;
    const results = await this.session.run(feeds);
    return this.parseOutputs(results);
  }

  // Convenience: run liveness using a video element and a bounding box ROI
  // bbox: { x, y, w, h } in pixels of the video space
  async checkVideoROI(videoEl, bbox) {
    if (!this.session) return { live: null, score: null, probs: [] };
    if (!videoEl || !bbox || !isFinite(bbox.x) || !isFinite(bbox.y) || !isFinite(bbox.w) || !isFinite(bbox.h)) {
      // Fallback: use whole frame if bbox invalid
      const c = document.createElement('canvas');
      const w = videoEl?.videoWidth || 640; const h = videoEl?.videoHeight || 480;
      c.width = w; c.height = h; c.getContext('2d')?.drawImage(videoEl, 0, 0, w, h);
      return this.check(c);
    }
    const c = document.createElement('canvas');
    c.width = Math.max(1, Math.floor(bbox.w));
    c.height = Math.max(1, Math.floor(bbox.h));
    const ctx = c.getContext('2d', { willReadFrequently: true });
    ctx.drawImage(videoEl, bbox.x, bbox.y, bbox.w, bbox.h, 0, 0, c.width, c.height);
    return this.check(c);
  }
}
