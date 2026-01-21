// public/js/presence/ui.js
export class PresenceUI {
    constructor() {
        this.toastContainer = document.getElementById("toastContainer");
        // Fallback: jika container toasts belum ada, buat otomatis
        if (!this.toastContainer) {
            const c = document.createElement("div");
            c.id = "toastContainer";
            c.className = "fixed top-6 right-6 z-50"; // gunakan satu slot; hindari stacking
            document.body.appendChild(c);
            this.toastContainer = c;
        }
        // Single-slot toast state
        this.currentToast = null;
        this._toastTimer = null;
        this._toastVariant = null;
        this.head = document.getElementById("logHead");
        this.body = document.getElementById("logBody");
        this.totalContainer = document.getElementById("totalContainer");
        this.totalLabel = document.getElementById("totalLabel");
        this.totalValue = document.getElementById("totalValue");
        this.employeesPanel = document.getElementById("employeesPanel");
        this.employeesList = document.getElementById("employeesList");
        this.employeesEmpty = document.getElementById("employeesEmpty");
        this.tablePanel = document.getElementById("tablePanel");
        this.statsPanel = document.getElementById("statsPanel");
        this.tabsNav = document.getElementById("tabsNav");
        this.clockEl = document.getElementById("clock");
        this.statsCanvas = document.getElementById("statsChart");
        this.statsChart = null;

        // Threshold terlambat default jam 07:00; bisa override via <body data-late-threshold="HH:MM">
        this.lateThreshold = (document.body && document.body.dataset && document.body.dataset.lateThreshold) || "07:00";

        this.inactiveModal = document.getElementById("inactiveModal");
        this.inactiveModalName = document.getElementById("inactiveModalName");
        this.inactiveModalMessage = document.getElementById("inactiveModalMessage");
        this.inactiveModalClose = document.querySelector("[data-inactive-modal-close]");
        if (this.inactiveModalClose) {
            this.inactiveModalClose.addEventListener("click", () => this.hideInactiveModal());
        }
        if (this.inactiveModal) {
            this.inactiveModal.addEventListener("click", (event) => {
                if (event.target === this.inactiveModal) {
                    this.hideInactiveModal();
                }
            });
        }
        document.addEventListener("keydown", (event) => {
            if (event.key === "Escape" && this.inactiveModal && !this.inactiveModal.classList.contains("hidden")) {
                this.hideInactiveModal();
            }
        });
    }

    startClock() {
        const tick = () => {
            const n = new Date();
            const hh = String(n.getHours()).padStart(2, "0");
            const mm = String(n.getMinutes()).padStart(2, "0");
            const ss = String(n.getSeconds()).padStart(2, "0");
            if (this.clockEl) this.clockEl.textContent = `${hh}:${mm}:${ss}`;
        };
        setInterval(tick, 1000);
        tick();
    }

    showStatus(msg, variant = "success") {
        if (!this.toastContainer) return;
        const cont = this.toastContainer;

        const baseClass = "pointer-events-auto flex items-start gap-6 rounded-2xl border px-8 py-6 shadow-2xl text-xl md:text-2xl max-w-xl";
        const pickColor = (v) =>
            v === "error"
                ? "border-red-300 bg-red-50 text-red-700"
                : "border-emerald-300 bg-emerald-50 text-emerald-700";

        const ensureToast = () => {
            if (this.currentToast) return this.currentToast;

            const toast = document.createElement("div");
            toast.setAttribute("role", "alert");
            toast.setAttribute("aria-live", "polite");

            const iconWrap = document.createElement("div");
            const text = document.createElement("span");
            text.className = "font-medium";
            const closeBtn = document.createElement("button");
            closeBtn.type = "button";
            closeBtn.className = "ml-2 text-inherit/70 hover:text-inherit";
            closeBtn.innerHTML =
                '<svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7 md:h-8 md:w-8" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>';

            closeBtn.addEventListener("click", () => {
                if (this._toastTimer) clearTimeout(this._toastTimer);
                this._toastTimer = null;
                if (toast.parentNode === cont) cont.removeChild(toast);
                this.currentToast = null;
                this._toastVariant = null;
            });

            toast.appendChild(iconWrap);
            toast.appendChild(text);
            toast.appendChild(closeBtn);

            cont.innerHTML = ""; // pastikan satu slot
            cont.appendChild(toast);

            this.currentToast = toast;
            this._toastIcon = iconWrap;
            this._toastText = text;
            return toast;
        };

        const toast = ensureToast();

        // Update classes & content
        toast.className = `${baseClass} ${pickColor(variant)}`;
        this._toastIcon.innerHTML =
            variant === "error"
                ? '<svg xmlns="http://www.w3.org/2000/svg" class="h-9 w-9 md:h-10 md:w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M12 2a10 10 0 100 20 10 10 0 000-20z"/></svg>'
                : '<svg xmlns="http://www.w3.org/2000/svg" class="h-9 w-9 md:h-10 md:w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>';
        this._toastText.textContent = msg;

        // Restart auto-dismiss timer (3500ms after last update)
        if (this._toastTimer) clearTimeout(this._toastTimer);
        this._toastTimer = setTimeout(() => {
            if (toast.parentNode === cont) cont.removeChild(toast);
            this.currentToast = null;
            this._toastVariant = null;
            this._toastTimer = null;
        }, 3500);

        // Flash animation to indicate update/new
        try {
            const flashColor = variant === "error" ? "rgba(239,68,68,0.35)" : "rgba(16,185,129,0.35)"; // red-500 / emerald-500
            toast.animate(
                [
                    { boxShadow: `0 0 0 0 ${flashColor}` },
                    { boxShadow: `0 0 0 14px ${flashColor}` },
                    { boxShadow: `0 0 0 0 ${flashColor}` },
                ],
                { duration: 500, easing: "ease-out" }
            );
        } catch (_) {
            // no-op if Web Animations API not available
        }
    }

    // Rate-limited toast untuk menghindari duplikasi
    showStatusOnce(key, msg, variant = "success", minIntervalMs = 1500) {
        this._toastKeys = this._toastKeys || new Map();
        const now = Date.now();
        const last = this._toastKeys.get(key) || 0;
        if (now - last < minIntervalMs) return;
        this._toastKeys.set(key, now);
        this.showStatus(msg, variant);
    }

    isLate(hhmm) {
        if (!hhmm) return false;
        const parse = (s) => {
            const parts = String(s).split(":").map(x => parseInt(x, 10));
            const h = isFinite(parts[0]) ? parts[0] : 0;
            const m = isFinite(parts[1]) ? parts[1] : 0;
            const sec = isFinite(parts[2]) ? parts[2] : 0;
            return { h, m, sec };
        };
        const a = parse(hhmm);
        const b = parse(this.lateThreshold);
        // terlambat jika lewat dari threshold (di atas jam 07:00)
        if (a.h > b.h) return true;
        if (a.h < b.h) return false;
        if (a.m > b.m) return true;
        if (a.m < b.m) return false;
        return a.sec > b.sec; // strict: 07:00:01 terlambat, 07:00:00 tidak
    }

    renderHeader(mode) {
        if (!this.head) return;
        if (mode === "all") {
            this.head.innerHTML = `
        <tr class="text-left">
          <th class="px-3 py-2 border-b border-neutral-200">No.</th>
          <th class="px-3 py-2 border-b border-neutral-200">Employee Name</th>
          <th class="px-3 py-2 border-b border-neutral-200 whitespace-nowrap">Date</th>
          <th class="px-3 py-2 border-b border-neutral-200 whitespace-nowrap">Check-in Time</th>
          <th class="px-3 py-2 border-b border-neutral-200 whitespace-nowrap">Check-out Time</th>
          <th class="px-3 py-2 border-b border-neutral-200">Status</th>
        </tr>`;
        } else {
            this.head.innerHTML = `
        <tr class="text-left">
          <th class="px-3 py-2 border-b border-neutral-200">No.</th>
          <th class="px-3 py-2 border-b border-neutral-200">Employee Name</th>
          <th class="px-3 py-2 border-b border-neutral-200 whitespace-nowrap">Check-in Time</th>
          <th class="px-3 py-2 border-b border-neutral-200 whitespace-nowrap">Check-out Time</th>
          <th class="px-3 py-2 border-b border-neutral-200">Status</th>
        </tr>`;
        }
    }

    renderRows(rows, mode) {
        if (!this.body) return;
        this.renderHeader(mode);
        this.body.innerHTML = "";
        rows.forEach((r, i) => {
            const tr = document.createElement("tr");
            tr.className = "border-t border-neutral-200";

            const statusHtml = this.isLate(r.jam_masuk)
                ? '<span class="inline-block px-2 py-1 rounded bg-red-100 text-red-700 font-semibold">Late</span>'
                : '<span class="inline-block px-2 py-1 rounded bg-emerald-100 text-emerald-700 font-semibold">On Time</span>';

            tr.innerHTML =
                mode === "all"
                    ? `
          <td class="px-3 py-2">${i + 1}</td>
          <td class="px-3 py-2 font-medium">${r.name}</td>
          <td class="px-3 py-2 font-mono whitespace-nowrap">${r.tanggal}</td>
          <td class="px-3 py-2 font-mono whitespace-nowrap">${r.jam_masuk || "-"}</td>
          <td class="px-3 py-2 font-mono whitespace-nowrap">${r.jam_keluar || "-"}</td>
          <td class="px-3 py-2">${statusHtml}</td>`
                    : `
          <td class="px-3 py-2">${i + 1}</td>
          <td class="px-3 py-2 font-medium">${r.name}</td>
          <td class="px-3 py-2 font-mono whitespace-nowrap">${r.jam_masuk || "-"}</td>
          <td class="px-3 py-2 font-mono whitespace-nowrap">${r.jam_keluar || "-"}</td>
          <td class="px-3 py-2">${statusHtml}</td>`;

            Array.from(tr.children).forEach((td) => td.classList.add("break-words"));
            this.body.appendChild(tr);
        });
    }

    renderStats(data) {
        if (!this.statsCanvas) return;

        // Bisa terima:
        // 1) bucket agregat: [{ tanggal, total, ontime?, late? }]
        // 2) raw rows: [{ tanggal, jam_masuk, ... }]
        let labels = [];
        let lateTotals = [];
        let ontimeTotals = [];
        let onlyTotals = false;

        const isBucketArray = Array.isArray(data) && data.length && (('total' in data[0]) || ('ontime' in data[0]) || ('late' in data[0]));

        if (isBucketArray) {
            labels = data.map(d => d.tanggal);

            const hasAnyLate = data.some(d => typeof d.late === "number");
            const hasAnyOntime = data.some(d => typeof d.ontime === "number");

            if (hasAnyLate || hasAnyOntime) {
                lateTotals = data.map(d => (typeof d.late === "number" ? d.late : 0));
                ontimeTotals = data.map(d => {
                    if (typeof d.ontime === "number") return d.ontime;
                    if (typeof d.total === "number" && typeof d.late === "number") return Math.max(0, d.total - d.late);
                    return 0;
                });
            } else {
                // Hanya total tanpa detail late/ontime → fallback ke single dataset
                onlyTotals = true;
                ontimeTotals = data.map(d => (typeof d.total === "number" ? d.total : 0));
            }
        } else {
            // Raw rows → hitung sendiri late & ontime
            const byDate = {};
            const lateByDate = {};
            (data || []).forEach((r) => {
                const k = r.tanggal || "-";
                byDate[k] = (byDate[k] || 0) + 1;
                const jm = r.jam_masuk;
                // Anggap entri tanpa jam_masuk sebagai terlambat (tidak memenuhi threshold)
                const consideredLate = (typeof jm === 'string' && jm.trim() !== '') ? this.isLate(jm) : true;
                if (consideredLate) {
                    lateByDate[k] = (lateByDate[k] || 0) + 1;
                }
            });
            labels = Object.keys(byDate);
            lateTotals = labels.map(k => lateByDate[k] || 0);
            ontimeTotals = labels.map(k => Math.max(0, (byDate[k] || 0) - (lateByDate[k] || 0)));
        }

        // Sortir kronologis (label format d-m-Y)
        const toIso = (dmy) => {
            const [d, m, y] = String(dmy).split("-");
            if (!d || !m || !y) return dmy;
            return `${y}-${m}-${d}`;
        };
        const order = labels
            .map((l, i) => ({ i, iso: toIso(l) }))
            .sort((a, b) => (a.iso < b.iso ? -1 : a.iso > b.iso ? 1 : 0))
            .map(o => o.i);

        labels = order.map(idx => labels[idx]);

        if (onlyTotals) {
            ontimeTotals = order.map(idx => ontimeTotals[idx]);
        } else {
            lateTotals = order.map(idx => lateTotals[idx]);
            ontimeTotals = order.map(idx => ontimeTotals[idx]);
        }

        const ctx = this.statsCanvas.getContext("2d");
        if (this.statsChart) {
            this.statsChart.destroy();
            this.statsChart = null;
        }

        const datasets = onlyTotals
            ? [
                {
                    label: "Total Attendance",
                    data: ontimeTotals,
                    backgroundColor: "#3b82f6", // biru (fallback dari versi simple)
                },
              ]
            : [
                {
                    label: "Total Late",
                    data: lateTotals,
                    backgroundColor: "#ef4444", // merah
                },
                {
                    label: "Total On Time",
                    data: ontimeTotals,
                    backgroundColor: "#10b981", // hijau
                },
              ];

        this.statsChart = new Chart(ctx, {
            type: "bar",
            data: { labels, datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: "top" } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
            },
        });
    }

    // Tampilkan daftar karyawan: hanya nama (unik)
    renderEmployees(rows) {
        if (!this.employeesPanel || !this.employeesList || !this.employeesEmpty) return;

        // Ambil unik per nama
        const seen = new Set();
        const uniques = [];
        (rows || []).forEach(r => {
            const name = (r && r.name) ? String(r.name) : '';
            if (!name || seen.has(name)) return;
            seen.add(name);
            uniques.push({ name });
        });

        // Sort alfabetis
        uniques.sort((a, b) => a.name.localeCompare(b.name, 'id'));

        this.employeesList.innerHTML = '';
        if (uniques.length === 0) {
            this.employeesEmpty.classList.remove('hidden');
            return;
        }
        this.employeesEmpty.classList.add('hidden');

        uniques.forEach(u => {
            const li = document.createElement('li');
            li.className = 'flex items-center justify-between px-3 py-2 rounded border border-neutral-200';
            li.innerHTML = `
                <div class="flex items-center gap-3">
                  <div class="h-8 w-8 rounded-full bg-neutral-200 grid place-items-center text-neutral-600">
                    <i class="fa-solid fa-user"></i>
                  </div>
                  <div class="flex flex-col"><span class="font-medium">${u.name}</span></div>
                </div>`;
            this.employeesList.appendChild(li);
        });
    }

    setTotal(labelText, value, { hide = false } = {}) {
        if (!this.totalContainer) return;
        if (hide) {
            this.totalContainer.classList.add('hidden');
            return;
        }
        this.totalContainer.classList.remove('hidden');
        if (this.totalLabel) this.totalLabel.textContent = String(labelText || '');
        if (this.totalValue) this.totalValue.textContent = (value === null || value === undefined) ? '' : String(value);
    }

    highlightRowByName(name) {
        if (!name) return;
        const rows = Array.from(this.body.querySelectorAll("tr"));
        const row = rows.find((tr) => tr.children[1]?.textContent?.trim() === name.trim());
        if (!row) return;
        row.classList.add("bg-emerald-900/30");
        setTimeout(() => row.classList.remove("bg-emerald-900/30"), 2000);
    }

    showInactiveModal({ name, message } = {}) {
        if (!this.inactiveModal) {
            this.showStatus(message || "This account is not active yet.", "error");
            return;
        }
        const displayName = name ? String(name) : "this user";
        if (this.inactiveModalName) {
            this.inactiveModalName.textContent = displayName;
        }
        if (this.inactiveModalMessage) {
            if (message) {
                this.inactiveModalMessage.textContent = message;
                this.inactiveModalMessage.classList.remove("hidden");
            } else {
                this.inactiveModalMessage.textContent = "";
                this.inactiveModalMessage.classList.add("hidden");
            }
        }
        this.inactiveModal.classList.remove("hidden");
        this.inactiveModal.setAttribute("aria-hidden", "false");
        if (document.body && document.body.classList) {
            document.body.classList.add("overflow-hidden");
        }
    }

    hideInactiveModal() {
        if (!this.inactiveModal) return;
        this.inactiveModal.classList.add("hidden");
        this.inactiveModal.setAttribute("aria-hidden", "true");
        if (document.body && document.body.classList) {
            document.body.classList.remove("overflow-hidden");
        }
    }
}
