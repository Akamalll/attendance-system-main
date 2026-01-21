// public/js/presence/api.js
export class PresenceApi {
  constructor({ csrfToken }) {
    this.csrf = csrfToken;
  }

  async fetchEmbeddings() {
    const res = await fetch('/presence/embeddings');
    return await res.json();
  }

  async fetchToday() {
    const res = await fetch('/presence/today');
    return await res.json();
  }

  async fetchStats(params = {}) {
    const q = new URLSearchParams(params).toString();
    const res = await fetch('/presence/stats' + (q ? `?${q}` : ''));
    return await res.json();
  }

  // Fetch raw attendance rows (optionally filtered by date range)
  async fetchAll(params = {}) {
    const q = new URLSearchParams(params).toString();
    const res = await fetch('/presence/all' + (q ? `?${q}` : ''));
    return await res.json();
  }

  async markPresence(userId) {
    const res = await fetch('/presence/mark', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': this.csrf,
      },
      body: JSON.stringify({ user_id: userId })
    });
    const text = await res.text();
    let payload = null;
    try {
      payload = text ? JSON.parse(text) : null;
    } catch (_) {
      payload = null;
    }

    if (res.status === 403 && payload && payload.status === 'inactive') {
      return {
        inactive: true,
        message: payload.message || 'This account is not active yet.',
        user: payload.user || null,
      };
    }

    if (!res.ok) {
      const reason = payload && payload.message ? payload.message : text;
      throw new Error(`markPresence failed: ${res.status} ${reason}`.trim());
    }

    return payload;
  }

  // Optional server-side check endpoint per spec. Returns null if not available or non-2xx.
  async checkAttendance(payload) {
    try {
      const res = await fetch('/attendance/check', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': this.csrf,
        },
        body: JSON.stringify(payload)
      });
      if (!res.ok) return null;
      return await res.json();
    } catch (_) {
      return null;
    }
  }
}
