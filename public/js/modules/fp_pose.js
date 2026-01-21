// public/js/modules/fp_pose.js
// Minimal utilities from Faceplugin fr_pose.js needed by liveness

export function softmax(arr) {
  if (!Array.isArray(arr)) return [];
  const exps = arr.map((v) => Math.exp(v));
  const sum = exps.reduce((a, b) => a + b, 0) || 1;
  return exps.map((e) => e / sum);
}

