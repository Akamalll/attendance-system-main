<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Tugas</title>
    <style>
        @page { margin: 24mm 18mm; }
        body { font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; font-size: 12px; color: #1f2937; }
        h1 { font-size: 20px; margin-bottom: 6px; color: #1d4ed8; }
        h2 { font-size: 14px; margin: 16px 0 8px; color: #1f2937; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #dbeafe; padding: 6px 8px; vertical-align: top; }
        th { background-color: #e0f2fe; color: #1d4ed8; font-weight: 600; text-transform: uppercase; font-size: 11px; }
        td { font-size: 11px; }
        .meta-table td { border: none; padding: 2px 0; }
        .summary-card { border: 1px solid #dbeafe; border-radius: 8px; padding: 10px 12px; }
        .summary-grid { width: 100%; margin: 12px 0 18px; }
        .summary-grid td { border: none; padding: 0 8px; }
        .summary-label { font-size: 10px; text-transform: uppercase; color: #0369a1; letter-spacing: 0.08em; }
        .summary-value { font-size: 18px; font-weight: 700; color: #0f172a; margin-top: 2px; }
        .text-muted { color: #64748b; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body>
@php
    $isPreview = !empty($previewMode);
    $downloadUrl = $downloadUrl ?? null;
    $generatedAtDisplay = $generatedAt instanceof \DateTimeInterface
        ? $generatedAt->timezone(config('app.timezone', 'Asia/Jakarta'))->format('d/m/Y H:i')
        : now()->format('d/m/Y H:i');
    $exportedName = optional($exportedBy)->name ?? '-';
    $statusDisplay = $filters['status'] ?? '';
    $statusLabel = match (\App\Models\Task::canonicalStatus($statusDisplay)) {
        \App\Models\Task::STATUS_ON_PROGRESS => 'Proses',
        \App\Models\Task::STATUS_SELESAI => 'Selesai',
        \App\Models\Task::STATUS_CANCELED => 'Dibatalkan',
        default => ($statusDisplay !== '' ? ucfirst($statusDisplay) : 'Semua Status'),
    };
    $dateRange = (($filters['start_date'] ?? '') || ($filters['end_date'] ?? ''))
        ? trim(($filters['start_date'] ?? '-') . ' s/d ' . ($filters['end_date'] ?? '-'))
        : 'Tidak ditentukan';
    $searchTerm = $filters['search'] ?? '';
@endphp

@if($isPreview)
    <div class="no-print" style="display:flex; justify-content:flex-end; gap:8px; margin-bottom:12px;">
        <button type="button" onclick="window.print();" style="display:inline-flex; align-items:center; gap:6px; padding:6px 14px; border-radius:999px; border:1px solid #cbd5f5; background:#e0f2fe; color:#1d4ed8; font-weight:600; font-size:12px; cursor:pointer;">
            Cetak
        </button>
        @if($downloadUrl)
            <a href="{{ $downloadUrl }}" target="_blank" rel="noopener"
               style="display:inline-flex; align-items:center; gap:6px; padding:6px 14px; border-radius:999px; border:1px solid #d1d5db; background:#fff; color:#1f2937; font-weight:600; font-size:12px; text-decoration:none;">
                Unduh PDF
            </a>
        @endif
    </div>
@endif

<h1>Laporan Rekap Tugas</h1>
<table class="meta-table">
    <tr>
        <td><strong>Dibuat pada</strong></td>
        <td>{{ $generatedAtDisplay }}</td>
        <td><strong>Zona Waktu</strong></td>
        <td>{{ $timezoneLabel ?? 'WIB' }}</td>
    </tr>
    <tr>
        <td><strong>Diekspor oleh</strong></td>
        <td>{{ $exportedName }}</td>
        <td><strong>Filter Status</strong></td>
        <td>{{ $statusLabel }}</td>
    </tr>
    <tr>
        <td><strong>Rentang Tanggal</strong></td>
        <td>{{ $dateRange }}</td>
        <td><strong>Pencarian</strong></td>
        <td>{{ $searchTerm !== '' ? $searchTerm : 'Semua' }}</td>
    </tr>
</table>

<table class="summary-grid">
    <tr>
        <td>
            <div class="summary-card">
                <div class="summary-label">Total</div>
                <div class="summary-value">{{ $summary['total'] ?? 0 }}</div>
            </div>
        </td>
        <td>
            <div class="summary-card">
                <div class="summary-label">Selesai</div>
                <div class="summary-value">{{ $summary['completed'] ?? 0 }}</div>
            </div>
        </td>
        <td>
            <div class="summary-card">
                <div class="summary-label">Dalam Proses</div>
                <div class="summary-value">{{ $summary['in_progress'] ?? 0 }}</div>
            </div>
        </td>
        <td>
            <div class="summary-card">
                <div class="summary-label">Dibatalkan</div>
                <div class="summary-value">{{ $summary['canceled'] ?? 0 }}</div>
            </div>
        </td>
    </tr>
</table>

<table>
    <thead>
        <tr>
            <th style="width: 40px;">No</th>
            <th>Nama Tugas</th>
            <th style="width: 120px;">Status</th>
            <th style="width: 80px;">Progress</th>
            <th style="width: 120px;">Tenggat</th>
            <th>PIC</th>
            <th style="width: 150px;">Terakhir Diperbarui</th>
        </tr>
    </thead>
    <tbody>
        @forelse($tasks as $index => $task)
            <tr>
                <td style="text-align: center;">{{ $index + 1 }}</td>
                <td>
                    <strong>{{ $task['name'] }}</strong><br>
                    <span class="text-muted">ID: {{ $task['id'] }}</span><br>
                    <span class="text-muted">Pembuat: {{ $task['creator_name'] ?? '-' }}</span>
                </td>
                <td>{{ $task['status_label'] }}</td>
                <td style="text-align: center;">{{ $task['progress'] }}%</td>
                <td>{{ $task['due_date_display'] ?? '-' }}</td>
                <td>{{ $task['pic_names'] ?? '-' }}</td>
                <td>{{ $task['updated_at_display'] ?? '-' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="7" style="text-align: center; padding: 16px;">
                    Tidak ada tugas yang memenuhi filter.
                </td>
            </tr>
        @endforelse
    </tbody>
</table>
</body>
@if($isPreview)
<script>
    window.addEventListener('load', function () {
        window.print();
    });
</script>
@endif
</html>
