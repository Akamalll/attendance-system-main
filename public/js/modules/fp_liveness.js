// public/js/modules/fp_liveness.js
// Lightweight liveness (anti-spoof) service using Faceplugin's fr_liveness.onnx idea.
// Implementation avoids OpenCV and uses Canvas2D for resize + ORT Web global (ort).

import { softmax } from './fp_pose.js';

export class FpLivenessService {
  constructor(modelUrl = '/models/fr_liveness.onnx') {
    this.modelUrl = modelUrl;
    this.session = null;
    this.inputName = 'input';
    this.inputSize = 128;
  }

  async load(statusCallback = null) {
    if (!window.ort || !ort.InferenceSession) {
      throw new Error('ONNX Runtime Web (ort) not found. Ensure ort.min.js is loaded.');
    }
    statusCallback && statusCallback('Loading liveness model...');
    // Prefer WASM; user environment already loads ort.min.js globally
    try {
      const opts = { executionProviders: ['wasm'], graphOptimizationLevel: 'all' };
      this.session = await ort.InferenceSession.create(this.modelUrl, opts);
      // Detect input name if available
      try {
        const names = this.session.inputNames;
        if (Array.isArray(names) && names.length) this.inputName = names[0];
      } catch (_) {}
      statusCallback && statusCallback('Liveness model ready.');
    } catch (e) {
      statusCallback && statusCallback('Failed to load liveness model.', true);
      throw e;
    }
  }

  toCHWFromCanvas(canvas, size = this.inputSize) {
    const t = document.createElement('canvas');
    t.width = size; t.height = size;
    const ctx = t.getContext('2d');
    ctx.drawImage(canvas, 0, 0, size, size);
    const { data, width, height } = ctx.getImageData(0, 0, size, size);
    const chw = new Float32Array(3 * width * height);
    const stride = width * height;
    for (let y = 0; y < height; y++) {
      for (let x = 0; x < width; x++) {
        const idx = (y * width + x) * 4;
        // Keep raw uint8 values (close to upstream impl), channel order RGB
        const r = data[idx];
        const g = data[idx + 1];
        const b = data[idx + 2];
        const o = y * width + x;
        chw[0 * stride + o] = r;
        chw[1 * stride + o] = g;
        chw[2 * stride + o] = b;
      }
    }
    return new ort.Tensor('float32', chw, [1, 3, height, width]);
  }

  async checkFromCanvas(cropCanvas) {
    if (!this.session) return { live: null };
    const input = this.toCHWFromCanvas(cropCanvas, this.inputSize);
    const feeds = {}; feeds[this.inputName] = input;
    const results = await this.session.run(feeds);
    // Try common keys
    const out = results['output'] || results[this.session.outputNames?.[0]];
    const data = Array.from(out?.data || []);
    if (!data.length) return { live: null };
    const probs = softmax(data);
    const score = probs[0] ?? 0;
    const live = score >= 0.70; // threshold similar to earlier heuristic
    return { live, score, probs };
  }

  async checkVideoROI(videoEl, bbox = null) {
    // If bbox provided, crop ROI first
    const c = document.createElement('canvas');
    if (bbox) {
      c.width = bbox.w; c.height = bbox.h;
      const ctx = c.getContext('2d');
      ctx.drawImage(videoEl, bbox.x, bbox.y, bbox.w, bbox.h, 0, 0, bbox.w, bbox.h);
    } else {
      const w = videoEl.videoWidth || 640; const h = videoEl.videoHeight || 480;
      c.width = w; c.height = h;
      const ctx = c.getContext('2d');
      ctx.drawImage(videoEl, 0, 0, w, h);
    }
    return this.checkFromCanvas(c);
  }
}
