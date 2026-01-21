// public/js/modules/attributeService.js
// Face attribute ONNX service (mask, glasses, sunglasses + liveness feature)
export class AttributeService {
  constructor(modelUrl = "/models/face_attr_model.onnx") {
    this.modelUrl = modelUrl;
    this.session = null;
    this.inputName = null;
    this.inputSize = 128; // default to 128x128 as requested
    this.outputNames = [];
    this.thresholds = { livenessMinP: 0.6, blinkMinP: 0.6 };
  }

  async load(statusCallback = null) {
    if (!window.ort || !ort.InferenceSession) {
      throw new Error("ONNX Runtime Web (ort) not found. Ensure ort.min.js is loaded.");
    }
    try {
      if (statusCallback) statusCallback("Loading face attribute model...");
      try {
        // WASM threading requires COOP/COEP; fallback to single-thread if not isolated
        ort.env.wasm.numThreads = (self?.crossOriginIsolated ? Math.max(2, Math.min(4, (navigator.hardwareConcurrency || 4))) : 1);
        ort.env.wasm.simd = true;
        // Ensure ORT can find wasm artifacts near the loaded ort script
        if (!ort.env.wasm.wasmPaths) {
          const script = Array.from(document.scripts || []).find(s => /onnxruntime-web|ort(\.min)?\.js/.test(s.src || ''));
          if (script && script.src) {
            const base = script.src.replace(/[^\/]+$/, '');
            ort.env.wasm.wasmPaths = base;
          }
        }
      } catch (_) {}
      // Try providers: WASM → WebGL → WebGPU → auto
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
        throw lastErr || new Error('No available ONNX Runtime Web backend for attribute model');
      }

      // Resolve input name and infer expected size
      if (Array.isArray(this.session.inputNames) && this.session.inputNames.length > 0) {
        this.inputName = this.session.inputNames[0];
      } else {
        this.inputName = "input"; // common default
      }
      try {
        const meta = this.session.inputMetadata?.[this.inputName];
        const dims = meta?.dimensions || meta?.shape || [];
        // Expect [1,3,128,128] or [1,128,128,3]
        const dimSet = dims.filter(d => typeof d === 'number');
        const size = dimSet.slice(-1)[0];
        if (typeof size === 'number' && size >= 64 && size <= 256) this.inputSize = size;
      } catch (_) {}

      // Output names
      if (Array.isArray(this.session.outputNames) && this.session.outputNames.length > 0) {
        this.outputNames = this.session.outputNames;
      }

      if (statusCallback) statusCallback("Attribute model ready.");
    } catch (err) {
      console.error("Failed to load attribute ONNX:", err);
      if (statusCallback) statusCallback("Failed to load attribute model.", true);
      throw err;
    }
  }

  // Convert a face crop canvas to tensor [1,3,H,W] normalized to [0,1]
  toTensorFromCanvas(canvas) {
    const S = this.inputSize;
    const t = document.createElement('canvas');
    t.width = S; t.height = S;
    const ctx = t.getContext('2d');
    ctx.drawImage(canvas, 0, 0, S, S);
    const { data, width, height } = ctx.getImageData(0, 0, S, S);
    const chw = new Float32Array(1 * 3 * height * width);
    const stride = width * height;
    for (let y = 0; y < height; y++) {
      for (let x = 0; x < width; x++) {
        const idx = (y * width + x) * 4;
        const r = data[idx] / 255;
        const g = data[idx + 1] / 255;
        const b = data[idx + 2] / 255;
        chw[0 * stride + y * width + x] = r;
        chw[1 * stride + y * width + x] = g;
        chw[2 * stride + y * width + x] = b;
      }
    }
    return new ort.Tensor('float32', chw, [1, 3, height, width]);
  }

  softmax(arr) {
    const max = Math.max(...arr);
    const exps = arr.map(v => Math.exp(v - max));
    const sum = exps.reduce((a, b) => a + b, 0);
    return exps.map(v => v / sum);
  }

  // Parse model outputs heuristically to { probs: {mask, glasses, sunglasses, liveness, blink}, feature: Float32Array }
  parseOutputs(results) {
    const keys = Object.keys(results);
    // Identify the feature vector as the longest 1D tensor
    let featureKey = null;
    let featureLen = -1;
    for (const k of keys) {
      const t = results[k];
      const d = t.dims || t.dims_ || t.dims0 || t.dims1 || t.dims2 || [];
      const size = (t.size !== undefined) ? t.size : (Array.isArray(t.data) ? t.data.length : (t.data?.length || 0));
      // If has 2-class logits, size is 2; feature vector likely > 8
      if (size > featureLen) {
        featureLen = size; featureKey = k;
      }
    }

    // Attempt to map small 2-class outputs by name first
    const attrKeys = keys.filter(k => k !== featureKey).sort();
    const attrProbs = { mask: 0, glasses: 0, sunglasses: 0, liveness: 0, blink: 0 };
    const mapByName = (key, p) => {
      const lk = key.toLowerCase();
      if (lk.includes('mask')) { attrProbs.mask = p[1]; return true; }
      if (lk.includes('sunglass')) { attrProbs.sunglasses = p[1]; return true; }
      if (lk.includes('glass')) { attrProbs.glasses = p[1]; return true; }
      if (lk.includes('live')) { attrProbs.liveness = p[1]; return true; }
      if (lk.includes('blink')) { attrProbs.blink = p[1]; return true; }
      return false;
    };
    const buffer = [];
    for (const k of attrKeys) {
      const out = results[k];
      const data = Array.from(out.data || []);
      if (data.length === 2) {
        const p = this.softmax(data);
        if (!mapByName(k, p)) buffer.push(p);
      }
    }
    // Heuristic fill remaining in priority order
    const order = ['mask','glasses','sunglasses','liveness','blink'];
    for (const p of buffer) {
      const next = order.find(n => attrProbs[n] === 0);
      if (!next) break;
      attrProbs[next] = p[1];
    }

    const feature = results[featureKey] ? new Float32Array(results[featureKey].data) : new Float32Array();
    return { probs: attrProbs, feature };
  }

  // Run inference on a cropped face canvas
  async infer(cropCanvas) {
    if (!this.session) throw new Error("Attribute model not loaded");
    const input = this.toTensorFromCanvas(cropCanvas);
    const feeds = {}; feeds[this.inputName] = input;
    const results = await this.session.run(feeds);
    return this.parseOutputs(results);
  }
}
