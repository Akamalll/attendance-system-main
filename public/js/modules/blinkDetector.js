// public/js/modules/blinkDetector.js
/**
 * Eye blink detection with adaptive thresholds
 */
export class BlinkDetector {
  constructor() {
    this.reset();

    // Constants
    // Make liveness slightly more sensitive
    this.MIN_BLINK_FRAMES = 1;      // accept faster blinks
    this.MAX_BLINK_FRAMES = 20;
    this.BASELINE_FRAMES = 8;       // faster calibration
    this.ADAPTATION_RATIO = 0.95;   // higher threshold -> easier to trigger blink
    this.LIVENESS_WINDOW_MS = 15000; // accept recent blink for longer (lenient)
    this.DEBUG = false;             // silence verbose logs by default
  }

  reset() {
    // Dynamic thresholds
    // Initial placeholders; will be set adaptively after calibration
    this.EAR_BLINK_THRESHOLD = 0.18;
    this.EAR_OPEN_THRESHOLD = 0.26;

    // State tracking
    this.blinkState = "calibrating";
    this.stuckInStateCounter = 0;
    this.lastStateChange = Date.now();

    // Blink counting
    this.blinkCount = 0;
    this.lastBlinkAt = 0;
    this.lowEarFrames = 0;

    // Adaptive threshold calculation
    this.baselineEAR = [];
    this.avgBaselineEAR = null;
    this.adaptiveThresholdsSet = false;

    // EAR history for analysis
    this.earHistory = [];
    this.earSmoothed = null;
  }

  calculateEyeAspectRatio(eyePoints, landmarks, width, height) {
    try {
      const getPoint = (idx) => {
        const point = landmarks[idx];
        return {
          x: point.x * width,
          y: point.y * height
        };
      };

      const distance = (p1, p2) => {
        return Math.sqrt(Math.pow(p1.x - p2.x, 2) + Math.pow(p1.y - p2.y, 2));
      };

      // Get eye corner points (horizontal distance)
      const leftCorner = getPoint(eyePoints.left);
      const rightCorner = getPoint(eyePoints.right);

      // Get vertical points
      const topPoints = eyePoints.top.map(getPoint);
      const bottomPoints = eyePoints.bottom.map(getPoint);

      // Calculate horizontal distance (eye width)
      const horizontalDist = distance(leftCorner, rightCorner);

      if (horizontalDist <= 0) return null;

      // Calculate average vertical distance (eye height)
      let verticalSum = 0;
      const minLength = Math.min(topPoints.length, bottomPoints.length);

      for (let i = 0; i < minLength; i++) {
        verticalSum += distance(topPoints[i], bottomPoints[i]);
      }

      const avgVerticalDist = verticalSum / minLength;

      // EAR = eye_height / eye_width
      return avgVerticalDist / horizontalDist;

    } catch (error) {
      console.warn("EAR calculation failed:", error);
      return null;
    }
  }

  calculateEAR(landmarks, width, height) {
    try {
      // MediaPipe Face Landmark indices
      const leftEye = {
        left: 33,      // outer corner
        right: 133,    // inner corner
        top: [159, 158, 157, 173],
        bottom: [144, 145, 153, 154]
      };

      const rightEye = {
        left: 362,     // outer corner
        right: 263,    // inner corner
        top: [386, 385, 384, 398],
        bottom: [374, 373, 380, 381]
      };

      const leftEAR = this.calculateEyeAspectRatio(leftEye, landmarks, width, height);
      const rightEAR = this.calculateEyeAspectRatio(rightEye, landmarks, width, height);

      if (leftEAR !== null && rightEAR !== null) {
        return (leftEAR + rightEAR) / 2.0;
      } else if (leftEAR !== null) {
        return leftEAR;
      } else if (rightEAR !== null) {
        return rightEAR;
      }

      return null;

    } catch (error) {
      console.error("Calculate EAR failed:", error);
      return null;
    }
  }

  updateBaselineEAR(ear) {
    if (this.baselineEAR.length < this.BASELINE_FRAMES) {
      this.baselineEAR.push(ear);
      return false; // Not ready yet
    }

    if (!this.adaptiveThresholdsSet) {
      // Calculate average baseline EAR
      this.avgBaselineEAR = this.baselineEAR.reduce((sum, val) => sum + val, 0) / this.baselineEAR.length;

      // Set adaptive thresholds based on baseline
      this.EAR_BLINK_THRESHOLD = this.avgBaselineEAR * this.ADAPTATION_RATIO;
      this.EAR_OPEN_THRESHOLD = this.avgBaselineEAR * 0.82; // lower to complete blink sooner

      this.adaptiveThresholdsSet = true;

      if (this.DEBUG) {
        console.log(`Adaptive thresholds set:`);
        console.log(`Baseline EAR: ${this.avgBaselineEAR.toFixed(3)}`);
        console.log(`Blink threshold: ${this.EAR_BLINK_THRESHOLD.toFixed(3)}`);
        console.log(`Open threshold: ${this.EAR_OPEN_THRESHOLD.toFixed(3)}`);
      }

      return true; // Ready
    }

    return true; // Already set
  }

  changeBlinkState(newState) {
    if (this.blinkState !== newState) {
      if (this.DEBUG) console.log(`State change: ${this.blinkState} -> ${newState}`);
      this.blinkState = newState;
      this.lastStateChange = Date.now();
      this.stuckInStateCounter = 0;
    }
  }

  detectStuckState() {
    const now = Date.now();
    const timeSinceStateChange = now - this.lastStateChange;

    // If stuck in same state for too long, reset
    if (timeSinceStateChange > 3000) { // 3 seconds
      if (this.DEBUG) console.log(`State stuck in "${this.blinkState}" for ${timeSinceStateChange}ms, resetting to open`);
      this.changeBlinkState("open");
      this.stuckInStateCounter = 0;
      return true;
    }

    return false;
  }

  processBlink(smoothedEar) {
    // Enhanced state machine for blink detection
    switch (this.blinkState) {
      case "open":
        if (smoothedEar < this.EAR_BLINK_THRESHOLD) {
          this.changeBlinkState("closing");
          this.lowEarFrames = 1;
          if (this.DEBUG) console.log(`Eye closing detected, EAR: ${smoothedEar.toFixed(3)} < ${this.EAR_BLINK_THRESHOLD.toFixed(3)}`);
        }
        break;

      case "closing":
        if (smoothedEar < this.EAR_BLINK_THRESHOLD) {
          this.lowEarFrames++;
          if (this.lowEarFrames >= this.MIN_BLINK_FRAMES) {
            this.changeBlinkState("closed");
            if (this.DEBUG) console.log(`Eye fully closed, frames: ${this.lowEarFrames}`);
          }
        } else if (smoothedEar > this.EAR_OPEN_THRESHOLD) {
          // Didn't close fully, back to open
          this.changeBlinkState("open");
          this.lowEarFrames = 0;
          if (this.DEBUG) console.log(`False closing, back to open`);
        }
        break;

      case "closed":
        if (smoothedEar < this.EAR_BLINK_THRESHOLD) {
          this.lowEarFrames++;
          if (this.lowEarFrames > this.MAX_BLINK_FRAMES) {
            if (this.DEBUG) console.log("Eye closed too long, forcing to opening state");
            this.changeBlinkState("opening");
          }
        } else {
          this.changeBlinkState("opening");
          if (this.DEBUG) console.log(`Eye starting to open, EAR: ${smoothedEar.toFixed(3)}`);
        }
        break;

      case "opening":
        if (smoothedEar >= this.EAR_OPEN_THRESHOLD) {
          // Blink completed successfully!
          this.blinkCount++;
          this.lastBlinkAt = Date.now();
          this.changeBlinkState("open");
          this.lowEarFrames = 0;
          if (this.DEBUG) console.log(`BLINK COMPLETED! Count: ${this.blinkCount}, EAR: ${smoothedEar.toFixed(3)} >= ${this.EAR_OPEN_THRESHOLD.toFixed(3)}`);
          return true; // Signal that a blink was completed
        } else if (smoothedEar < this.EAR_BLINK_THRESHOLD) {
          // Eye closed again - might be another blink
          this.changeBlinkState("closed");
          if (this.DEBUG) console.log(`Eye closed again during opening`);
        }
        break;
    }
    return false; // No blink completed
  }

  processLandmarks(landmarks, width, height) {
    const avgEar = this.calculateEAR(landmarks, width, height);

    if (avgEar !== null) {
      // Smooth EAR values
      if (this.earSmoothed === null) {
        this.earSmoothed = avgEar;
      } else {
        // More responsive smoothing (lenient)
        this.earSmoothed = 0.5 * this.earSmoothed + 0.5 * avgEar;
      }

      // Store history
      this.earHistory.push({
        raw: avgEar,
        smoothed: this.earSmoothed,
        timestamp: Date.now()
      });
      if (this.earHistory.length > 60) this.earHistory.shift();

      // Handle calibration phase
      if (this.blinkState === "calibrating") {
        const ready = this.updateBaselineEAR(this.earSmoothed);
        if (ready) {
          // Switch to active detection after calibration
          this.changeBlinkState("open");
        }
        return { calibrationComplete: ready, blinkDetected: false };
      } else {
        // Process blink detection
        const blinkDetected = this.processBlink(this.earSmoothed);
        this.detectStuckState();
        return { calibrationComplete: true, blinkDetected };
      }
    }

    return { calibrationComplete: false, blinkDetected: false };
  }

  // Method to handle when no face is detected
  handleNoFace() {
    this.lowEarFrames = 0;
    if (this.blinkState !== "calibrating") {
      this.changeBlinkState("open");
    }
    // Reset recent blink so next appearance requires a new blink
    this.lastBlinkAt = 0;
    this.earSmoothed = null;
  }

  hasRecentBlink() {
    return (Date.now() - this.lastBlinkAt) <= this.LIVENESS_WINDOW_MS;
  }

  getCalibrationProgress() {
    return Math.min(this.baselineEAR.length, this.BASELINE_FRAMES);
  }

  isCalibrated() {
    return this.adaptiveThresholdsSet;
  }

  getBlinkData() {
    return {
      count: this.blinkCount,
      history: this.earHistory.slice(-10),
      adaptiveThresholds: {
        baseline: this.avgBaselineEAR,
        blinkThreshold: this.EAR_BLINK_THRESHOLD,
        openThreshold: this.EAR_OPEN_THRESHOLD
      }
    };
  }

  // Additional getter methods for status reporting
  getCurrentState() {
    return this.blinkState;
  }

  getSmoothedEAR() {
    return this.earSmoothed;
  }

  getThresholds() {
    return {
      blink: this.EAR_BLINK_THRESHOLD,
      open: this.EAR_OPEN_THRESHOLD,
      baseline: this.avgBaselineEAR
    };
  }

  // Reset transient state but keep calibration thresholds for retry flows
  resetForRetry() {
    // Do not modify adaptive thresholds or baseline averages
    this.blinkState = "open";
    this.stuckInStateCounter = 0;
    this.lastStateChange = Date.now();
    this.blinkCount = 0;
    this.lastBlinkAt = 0;
    this.lowEarFrames = 0;
    this.earHistory = [];
    this.earSmoothed = null;
  }
}
