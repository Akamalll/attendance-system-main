// public/js/modules/presence/recognition.js
import { MediaPipeLoader } from '/js/modules/mediapipeLoader.js';
import { EmbeddingService } from '/js/modules/embeddingService.js';
import { AttributeService } from '/js/modules/attributeService.js';
import { BlinkDetector } from '/js/modules/blinkDetector.js';
import { CameraManager } from '/js/modules/cameraManager.js';

export class RecognitionController {
  constructor({ ui, api }) {
    this.ui = ui;
    this.api = api;
    this.video = document.getElementById('videoMirror');
    this.nameBox = document.getElementById('namaInput');
    this.inlineStatus = document.getElementById('inlineStatus');
    this.inlineName = document.getElementById('inlineName');
    // Integrasikan hint/status ke dalam box nama (kiri)
    this.hintEl = this.inlineStatus;

    this.landmarker = null;
    this.embedder = null;
    this.attrSvc = null;
    this.livenessSvc = null; // deprecated
    this.blink = new BlinkDetector();
    this.camera = new CameraManager();
    this.loadedModels = [];

    this.datasetNorm = [];
    this.cooldownMs = 60000; // delay per user
    this.lastMarked = new Map();
    this.inactiveUsers = new Map();

    this.attrCfg = {
      LOOP_INTERVAL_MS: 100,
      BBOX_SCALE: 1.3,
      MASK_MAX_P: 0.5,
      GLASSES_MAX_P: 0.5,
      SUNGLASSES_MAX_P: 0.3,
    };

    this.lastAttrInferAt = 0;
    this.lastAttrProbs = null;
    this.cachedAttrSafe = null;

    this.blinkCalibrated = false;
    this.blinkSatisfied = false;

    this.warmupMs = 500;
    this.warmupUntil = 0;
    // Stabilitas wajah (agar kamera sempat fokus dan bounding box stabil)
    this.stableFrames = 0;
    this.stableRequired = 6; // jumlah frame stabil sebelum lanjut
    this.lastBox = null;
    this.moveThreshPx = 12; // toleransi pergeseran posisi (px)
    this.scaleThresh = 0.08; // toleransi perubahan skala (8%)
    // Global camera warmup to allow autofocus/exposure to settle before liveness/embedding
    this.cameraWarmupMs = 800;
    this.cameraWarmupUntil = 0;
    // Shorter grace period after a new face appears
    this.appearGraceMs = 300;

    // Shorter pause after warnings before re-checking
    this.pauseMs = 200;
    this.detectPauseUntil = 0;

    this.matchCooldownMs = 900;
    this.lastMatchAt = 0;
    this.recognitionCooldownUntil = 0;

    this.facePresent = false;
    this.recognizedThisAppearance = false;
    this.attemptedThisAppearance = false;
    this.appearanceAt = 0;

    this.markingInProgress = false;

    this.off = document.createElement('canvas');
    this.offctx = this.off.getContext('2d');
    this.crop = document.createElement('canvas');
    this.cropctx = this.crop.getContext('2d');

    this.stepIds = ['step-models','step-camera','step-spoof','step-embed','step-match'];
    this.setStep = (idx, state) => {
      const id = this.stepIds[idx];
      const el = document.getElementById(id);
      if (!el) return;
      el.classList.remove('bg-neutral-50','text-neutral-600','border-neutral-300');
      el.classList.remove('bg-blue-50','text-blue-700','border-blue-300');
      el.classList.remove('bg-emerald-50','text-emerald-700','border-emerald-300');
      el.classList.remove('bg-red-50','text-red-700','border-red-300');
      if (state === 'done') {
        el.classList.add('bg-emerald-50','text-emerald-700','border-emerald-300');
      } else if (state === 'error') {
        el.classList.add('bg-red-50','text-red-700','border-red-300');
      } else {
        el.classList.add('bg-white','text-neutral-600','border-neutral-300');
      }
    };
    this.updateStatus = (msg, variant = 'info') => {
      if (this.inlineStatus) this.inlineStatus.textContent = msg;
      console.log('status:', msg);
    };

    this.resetSteps = () => {
      this.stepIds.forEach((_,i)=>this.setStep(i,'idle'));
      // Saat reset, tandai langkah awal sebagai aktif (biru)
      this.setStep(0,'active');
      this.updateStatus('Loading model...', 'active');
    };
    this.resetSteps();
  }

  setEmbeddings(list) {
    this.datasetNorm = (Array.isArray(list) ? list : []).map(item => {
      const emb = Array.isArray(item.embedding) ? item.embedding : [];
      let s = 0;
      for (const v of emb) s += v * v;
      s = Math.sqrt(s) || 1;
      return { ...item, embedding: emb.map(v => v / s) };
    });
  }

  async init() {
    this.updateStatus('Preparing face detector...', 'active');
    console.log('Loading MediaPipe face landmarker');
    const vision = await MediaPipeLoader.loadVision();
    this.landmarker = await MediaPipeLoader.createLandmarker(vision);
    this.loadedModels.push('mediapipe');
    console.log('Loaded MediaPipe face landmarker');

    this.embedder = new EmbeddingService('/models/ghostfacenet.onnx');
    this.updateStatus('Preparing face recognizer...', 'active');
    console.log('Loading embedding model ghostfacenet.onnx');
    try {
      await this.embedder.load((msg, err)=>this.updateStatus(msg, err?'error':'active'));
      this.loadedModels.push('ghostfacenet');
      console.log('Loaded embedding model ghostfacenet.onnx');
    } catch(_) {}
    try {
      this.updateStatus('Preparing mask/glasses check...', 'active');
      console.log('Loading attribute model face_attr_model.onnx');
      this.attrSvc = new AttributeService('/models/face_attr_model.onnx');
      await this.attrSvc.load((msg, err)=>this.updateStatus(msg, err?'error':'active'));
      this.loadedModels.push('face_attr_model');
      console.log('Loaded attribute model face_attr_model.onnx');
    } catch(_) { this.attrSvc = null; }
    this.updateStatus('Get ready to blink for liveness verification...', 'active');
    console.log('Blink detector ready using MediaPipe landmarker.');
    this.loadedModels.push('blink-detector');

    console.log('Models loaded:', this.loadedModels.join(', '));

    try { await this.warmupModels(); } catch(_) {}
    this.setStep(0,'done');
    this.updateStatus('System ready. Activating camera...', 'active');
    this.setStep(1,'active');
    await this.startCamera();
    this.setStep(1,'done');
    // Instruksi awal saat presensi dimulai: tatap kamera dan dekatkan wajah
    this.updateStatus('Camera ready. Look at the camera and move closer.', 'active');
    this.scheduleNextTick();
  }

  async warmupModels() {
    try {
      if (this.attrSvc && this.attrSvc.session) {
        const S = this.attrSvc.inputSize || 128;
        const c = document.createElement('canvas'); c.width = S; c.height = S;
        const ctx = c.getContext('2d'); ctx.fillStyle = '#000'; ctx.fillRect(0,0,S,S);
        await this.attrSvc.infer(c);
      }
    } catch(_) {}
  }

  async startCamera() {
    // Use CameraManager for robust checks and messages
    if (!this.camera.isSecureContext()) {
      this.updateStatus('Camera access requires HTTPS or localhost. Open on https:// or via php artisan serve.', 'error');
      throw new Error('Insecure context');
    }
    if (!navigator.mediaDevices?.getUserMedia) {
      this.updateStatus('Browser does not support camera access.', 'error');
      throw new Error('getUserMedia unsupported');
    }
    try {
      await this.camera.setupCamera(this.video, null, (msg, isErr) => this.updateStatus(msg, isErr ? 'error' : 'active'));
      // Ensure metadata loaded
      if (this.video.readyState < 2) {
        await new Promise(res => this.video.addEventListener('loadeddata', res, { once: true }));
      }
      this.warmupUntil = Date.now() + this.warmupMs;
      this.cameraWarmupUntil = Date.now() + this.cameraWarmupMs;
    } catch (err) {
      const msg = CameraManager.humanizeGetUserMediaError(err);
      this.updateStatus(msg, 'error');
      throw err;
    }
  }

  scheduleNextTick() {
    clearTimeout(this._tickTid);
    this._tickTid = setTimeout(() => this.tick(), this.attrCfg.LOOP_INTERVAL_MS);
  }

  async tick() {
    if (!this.landmarker || !this.video || this.video.readyState < 2 || document.hidden) { this.scheduleNextTick(); return; }
    const res = this.landmarker.detectForVideo(this.video, performance.now());
    const faces = res?.faceLandmarks || [];
    if (!faces.length) {
      const now = Date.now();
      if (!this.faceGoneAt) this.faceGoneAt = now;
      if (this.facePresent && (now - this.faceGoneAt) < 250) {
        this.scheduleNextTick();
        return;
      }
      // Status kiri + placeholder nama kanan
      if (this.inlineStatus) this.inlineStatus.textContent = 'Look at the camera and move closer';
      if (this.inlineName) {
        this.inlineName.textContent = 'Name will appear here';
        this.inlineName.classList.add('italic','text-neutral-500');
        this.inlineName.classList.remove('text-black');
      }
      if (this.nameBox) {
        this.nameBox.classList.add('text-neutral-700');
        this.nameBox.classList.remove('text-black');
      }
      // Samakan instruksi sederhana agar mudah dipahami
      this.updateStatus('Look at the camera and move closer until your face is clear.', 'active');
      this.facePresent = false;
      this.recognizedThisAppearance = false;
      this.attemptedThisAppearance = false;
      this.appearanceAt = 0;
      this.recognitionCooldownUntil = 0;
      this.warmupUntil = 0;
      this.cachedAttrSafe = null;
      this.lastAttrProbs = null;
      this.blink.handleNoFace();
      this.blinkCalibrated = false;
      this.blinkSatisfied = false;
      this.detectPauseUntil = 0;
      this.lastMatchAt = 0;
      this.faceGoneAt = 0;
      this.stableFrames = 0;
      this.lastBox = null;
      // Saat reset/menunggu wajah, tampilkan langkah yang aktif sebagai biru
      // Model dan Kamera sudah lewat (hijau), Cek Wajah aktif (biru)
      this.setStep(2,'active'); this.setStep(3,'idle'); this.setStep(4,'idle');
      this.scheduleNextTick();
      return;
    }
    this.faceGoneAt = 0;
    const lm = faces[0];
    const now = Date.now();
    // Global camera warmup gate before running liveness/embedding
    if (now < this.cameraWarmupUntil) {
      this.updateStatus('Waiting for camera focus...', 'active');
      this.scheduleNextTick();
      return;
    }
    if (this.attemptedThisAppearance) {
      console.log('skip: already attempted this appearance');
      this.scheduleNextTick();
      return;
    }
    if (now < this.detectPauseUntil) {
      console.log('skip: paused until', this.detectPauseUntil - now, 'ms');
      this.scheduleNextTick();
      return;
    }
    const w = this.video.videoWidth || 640, h = this.video.videoHeight || 480;
    const bbox = EmbeddingService.computeBbox(lm, w, h, this.attrCfg.BBOX_SCALE);
    this.crop.width = bbox.w; this.crop.height = bbox.h;
    this.cropctx.drawImage(this.video, bbox.x, bbox.y, bbox.w, bbox.h, 0, 0, bbox.w, bbox.h);

    if (!this.facePresent) {
      this.facePresent = true;
      this.recognizedThisAppearance = false;
      this.attemptedThisAppearance = false;
      this.appearanceAt = now;
      this.warmupUntil = now + this.warmupMs;
      this.stableFrames = 0;
      this.lastBox = null;
      this.blink.reset();
      this.blinkCalibrated = false;
      this.blinkSatisfied = false;
      if (this.inlineName) {
        this.inlineName.textContent = 'Name will appear here';
        this.inlineName.classList.add('italic','text-neutral-500');
        this.inlineName.classList.remove('text-black');
      }
      if (this.nameBox) { this.nameBox.classList.add('text-neutral-700'); this.nameBox.classList.remove('text-black'); }
      this.setStep(2,'idle'); this.setStep(3,'idle'); this.setStep(4,'idle');
      this.updateStatus('Face detected. Waiting for camera focus...', 'active');
    }

    const blinkInfo = this.blink.processLandmarks(lm, w, h);
    if (blinkInfo?.calibrationComplete) this.blinkCalibrated = true;
    this.blinkSatisfied = this.blink.hasRecentBlink();

    if (now < this.warmupUntil) {
      // wait for camera/landmarks to stabilize
      this.scheduleNextTick();
      return;
    }

    // Cek stabilitas bounding box: butuh beberapa frame stabil sebelum lanjut
    if (bbox && bbox.w && bbox.h) {
      if (!this.lastBox) {
        this.lastBox = { ...bbox };
        this.stableFrames = 1;
      } else {
        const dx = Math.abs(bbox.x - this.lastBox.x);
        const dy = Math.abs(bbox.y - this.lastBox.y);
        const dw = Math.abs(bbox.w - this.lastBox.w) / Math.max(1, this.lastBox.w);
        const dh = Math.abs(bbox.h - this.lastBox.h) / Math.max(1, this.lastBox.h);
        const moveOk = (dx <= this.moveThreshPx) && (dy <= this.moveThreshPx);
        const scaleOk = (dw <= this.scaleThresh) && (dh <= this.scaleThresh);
        if (moveOk && scaleOk) this.stableFrames++; else this.stableFrames = 1;
        this.lastBox = { ...bbox };
      }
    }
    if (this.stableFrames < this.stableRequired) {
      this.updateStatus('Waiting for camera focus...', 'active');
      this.scheduleNextTick();
      return;
    }

    if (this.attemptedThisAppearance) {
      this.scheduleNextTick();
      return;
    }

    // Attribute check
    this.setStep(2,'active');
    let hasMask=false, hasGlasses=false, hasSun=false;
    if (this.attrSvc && this.attrSvc.session && ((now - this.lastAttrInferAt) >= 500)) {
      let attr; try { attr = await this.attrSvc.infer(this.crop); } catch(_) { attr = null; }
      const probs = attr?.probs || {};
      hasMask = (probs.mask||0) > this.attrCfg.MASK_MAX_P;
      hasGlasses = (probs.glasses||0) > this.attrCfg.GLASSES_MAX_P;
      hasSun = (probs.sunglasses||0) > this.attrCfg.SUNGLASSES_MAX_P;
      this.lastAttrProbs = probs;
      this.cachedAttrSafe = !(hasMask||hasGlasses||hasSun);
      this.lastAttrInferAt = now;
    } else {
      const probs = this.lastAttrProbs || {};
      hasMask = (probs.mask||0) > this.attrCfg.MASK_MAX_P;
      hasGlasses = (probs.glasses||0) > this.attrCfg.GLASSES_MAX_P;
      hasSun = (probs.sunglasses||0) > this.attrCfg.SUNGLASSES_MAX_P;
    }
    if (this.cachedAttrSafe === false) {
      let msg = 'Facial attributes are blocking detection. Please remove masks or glasses.';
      if (hasMask && (hasGlasses || hasSun)) msg = 'Mask and glasses detected. Please remove both.';
      else if (hasMask) msg = 'Mask detected. Please remove the mask.';
      else if (hasSun) msg = 'Sunglasses detected. Please remove the sunglasses.';
      else if (hasGlasses) msg = 'Glasses detected. Please remove the glasses.';
      if (this.hintEl) this.hintEl.textContent = msg;
      if (this.ui && typeof this.ui.showStatusOnce === 'function') {
        this.ui.showStatusOnce('attr-block', msg, 'error', 2000);
      }
      this.updateStatus(msg, 'error');
      this.detectPauseUntil = now + this.pauseMs;
      this.scheduleNextTick();
      return;
    }
    // Pemeriksaan liveness berbasis kedipan
    if (this.appearanceAt && (now - this.appearanceAt) < this.appearGraceMs) {
      this.updateStatus('Preparing blink check...', 'active');
      this.scheduleNextTick();
      return;
    }
    if (!this.blinkCalibrated) {
      const msg = 'Calibrating blink... blink naturally.';
      this.updateStatus(msg, 'active');
      if (this.hintEl) this.hintEl.textContent = 'Blink once naturally.';
      this.scheduleNextTick();
      return;
    }
    if (!this.blinkSatisfied) {
      const msg = 'Please blink to verify liveness.';
      this.updateStatus(msg, 'active');
      if (this.hintEl) this.hintEl.textContent = 'Blink once to continue.';
      this.scheduleNextTick();
      return;
    }
    // Ambil ulang frame terbaru setelah lulus pemeriksaan kedipan sebelum embedding
    this.cropctx.drawImage(this.video, bbox.x, bbox.y, bbox.w, bbox.h, 0, 0, bbox.w, bbox.h);
    this.setStep(2,'done');
    // Embedding
    if (now < this.recognitionCooldownUntil) {
      console.log('cooldown: recognition, remain', this.recognitionCooldownUntil - now, 'ms');
      const remain = Math.ceil((this.recognitionCooldownUntil - now)/1000);
      if (this.hintEl) this.hintEl.textContent = `Attendance already recorded. Wait ${remain}s...`;
      this.scheduleNextTick();
      return;
    }
    if ((now - this.lastMatchAt) < this.matchCooldownMs) {
      console.log('cooldown: match, remain', this.matchCooldownMs - (now - this.lastMatchAt), 'ms');
      if (this.hintEl) this.hintEl.textContent = 'Waiting before matching...';
      this.scheduleNextTick();
      return;
    }
    console.log('proceed: liveness OK, starting embedding');
    this.updateStatus('Face is clear. Processing...', 'active');
    this.setStep(3,'active');
    if (this.hintEl) this.hintEl.textContent = 'Calculating facial features...';
    // Ensure embedder session is loaded
    if (!this.embedder || !this.embedder.session) {
      try {
        if (!this.embedder) this.embedder = new EmbeddingService('/models/ghostfacenet.onnx');
        await this.embedder.load((msg, err)=>this.updateStatus(msg, err?'error':'active'));
        this.loadedModels?.push?.('ghostfacenet');
      } catch (e) {
        console.warn('embedding model load failed', e);
        this.updateStatus('Recognition system is not ready yet. Please try again...', 'error');
        this.detectPauseUntil = now + 800;
        this.setStep(3,'idle');
        this.scheduleNextTick();
        return;
      }
    }
    let emb=null; try { emb = await this.embedder.embedFromCanvas(this.crop); } catch(e) { console.warn('embed error', e); emb=null; }
    if (!(emb instanceof Float32Array)) {
      this.setStep(3,'idle');
      this.updateStatus('Failed to process face', 'error');
      // allow retry for current appearance
      this.detectPauseUntil = now + 600;
      this.scheduleNextTick();
      return;
    }
    this.setStep(3,'done');
    // mark that we've attempted for this appearance only after successful embedding
    this.attemptedThisAppearance = true;
    this.updateStatus('Processing complete. Searching for a name...', 'active');
    let s=0; for(const v of emb) s+=v*v; s=Math.sqrt(s)||1; const embN = new Float32Array(emb.length); for(let i=0;i<emb.length;i++) embN[i]=emb[i]/s;

    // Matching
    this.setStep(4,'active');
    if (this.hintEl) this.hintEl.textContent = 'Mencari nama...';

    if (!this.datasetNorm || !this.datasetNorm.length) {
      this.attemptedThisAppearance = true;
      this.setStep(4,'done');
      this.updateStatus('Face data unavailable', 'error');
      this.scheduleNextTick();
      return;
    }
    let best=null; for(const d of this.datasetNorm){ let dot=0; const b=d.embedding; const n=Math.min(embN.length,b.length); for(let i=0;i<n;i++) dot+=embN[i]*b[i]; const sim=dot; if(!best||sim>best.sim) best={sim,item:d}; }
    if (best && best.sim >= 0.50) {
      const uid=best.item.user_id, nm=best.item.name; this.activeUserId=uid;
      if (this.inlineName) {
        this.inlineName.textContent = nm;
        this.inlineName.classList.remove('italic','text-neutral-500');
        this.inlineName.classList.add('text-black');
      }
      if (this.nameBox) { this.nameBox.classList.remove('text-neutral-700'); this.nameBox.classList.add('text-black'); }
    if (this.hintEl) this.hintEl.textContent = 'Recording attendance...';
      let markResult = null;
      let markError = null;
      try{
        markResult = await this.markPresence(uid,nm);
      } catch(err) {
        markError = err;
      }
      if (markError) {
        console.warn('markPresence error', markError);
        this.ui?.showStatus('Failed to record attendance','error');
        this.recognitionCooldownUntil = Date.now() + 3000;
        this.recognizedThisAppearance = true;
        this.attemptedThisAppearance = true;
        this.setStep(4,'error');
        this.updateStatus('Failed to record attendance', 'error');
        if (this.hintEl) this.hintEl.textContent = 'Failed to record attendance.';
      } else if (markResult && markResult.inactive) {
        const inactiveMsg = markResult.message || 'This account is not active yet.';
        this.recognitionCooldownUntil = Date.now() + 4000;
        this.recognizedThisAppearance = true;
        this.attemptedThisAppearance = true;
        this.setStep(4,'error');
        this.updateStatus(inactiveMsg, 'error');
        if (this.hintEl) this.hintEl.textContent = inactiveMsg;
      } else if (markResult && markResult.skipped) {
        const infoMsg = markResult.message || 'Attendance already recorded.';
        const tone = markResult.reason === 'cooldown' ? 'success' : 'error';
        this.recognitionCooldownUntil = Date.now() + 4000;
        this.recognizedThisAppearance = true;
        this.attemptedThisAppearance = true;
        this.setStep(4, tone === 'success' ? 'done' : 'error');
        this.updateStatus(infoMsg, tone);
        if (this.hintEl) this.hintEl.textContent = infoMsg;
      } else {
        if(this.hintEl) this.hintEl.textContent = `Thank you, ${nm}! Attendance recorded.`;
        this.recognitionCooldownUntil = Date.now() + 5000;
        this.recognizedThisAppearance = true;
        this.attemptedThisAppearance = true;
        this.setStep(4,'done');
        this.updateStatus(`Thank you, ${nm}! Attendance recorded.`, 'success');
      }
    } else {
      if (this.ui && typeof this.ui.showStatusOnce === 'function') {
        this.ui.showStatusOnce(`unknown-${this.appearanceAt||now}`, 'Face not recognized', 'error', 2000);
      } else {
        this.ui?.showStatus('Face not recognized','error');
      }
      this.attemptedThisAppearance = true;
      this.setStep(4,'done');
      this.updateStatus('Face not recognized', 'error');
    }
    this.lastMatchAt = now;
    this.scheduleNextTick();
  }

  async markPresence(userId, name){
    const now = Date.now();
    if (this.lastMarked.has(userId)) {
      const diff = now - this.lastMarked.get(userId);
      if (diff < this.cooldownMs) {
        const remainSec = Math.ceil((this.cooldownMs - diff) / 1000);
        const msg = `Attendance for ${name || 'user'} has already been recorded. Try again in ${remainSec} seconds.`;
        if (this.ui && typeof this.ui.showStatusOnce === 'function') {
          this.ui.showStatusOnce(
            `cooldown-${userId}`,
            msg,
            'error',
            2500
          );
        } else {
          this.ui?.showStatus(msg, 'error');
        }
        if (this.hintEl) this.hintEl.textContent = msg;
        return { skipped: true, reason: 'cooldown', message: msg };
      }
      this.lastMarked.delete(userId);
    }

    if (this.inactiveUsers.has(userId)) {
      const diff = now - this.inactiveUsers.get(userId);
      if (diff < this.cooldownMs) {
        const msg = `${name || 'User'} account is not active yet.`;
        if (this.ui && typeof this.ui.showStatusOnce === 'function') {
          this.ui.showStatusOnce(`inactive-${userId}`, msg, 'error', 2500);
        } else {
          this.ui?.showStatus(msg, 'error');
        }
        if (this.hintEl) this.hintEl.textContent = msg;
        return { inactive: true, skipped: true, reason: 'inactive', message: msg };
      }
      this.inactiveUsers.delete(userId);
    }

    if (this.markingInProgress) return null;
    this.markingInProgress = true;

    try {
      const data = await this.api.markPresence(userId);

      if (data && data.inactive) {
        const message = data.message || `${name || 'User'} account is not active yet.`;
        this.inactiveUsers.set(userId, now);
        if (this.inlineStatus) this.inlineStatus.textContent = message;
        if (this.hintEl) this.hintEl.textContent = message;
        if (this.ui && typeof this.ui.showInactiveModal === 'function') {
          this.ui.showInactiveModal({
            name: name || (data.user && data.user.name) || null,
            message,
          });
        } else {
          this.ui?.showStatus(message, 'error');
        }
        if (this.activeUserId === userId) this.activeUserId = null;
        return { ...data, message, skipped: true, reason: 'inactive' };
      }

      this.lastMarked.set(userId, now);
      this.activeUserId = userId;
      const payload = (data && typeof data === 'object') ? data : {};
      const resolvedName = name || payload?.absensi?.name || 'User';
      if (this.inlineName && resolvedName) {
        this.inlineName.textContent = resolvedName;
        this.inlineName.classList.remove('italic','text-neutral-500');
        this.inlineName.classList.add('text-black');
      }
      this.ui.showStatus(`Thank you, ${resolvedName}! Attendance recorded.`);
      return { ...payload, success: true };
    } catch (e) {
      this.ui.showStatus('Failed to record attendance','error');
      if (this.activeUserId === userId) this.activeUserId = null;
      throw e;
    } finally {
      this.markingInProgress = false;
    }
  }
}
