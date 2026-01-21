<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Kehadiran Pegawai</title>
    <style>
        :root{
            --ink:#0b1220; --muted:#4b5563; --soft:#6b7280;
            --line:#d1d5db; --bg-soft:#f8fafc; --accent:#111827;
        }

        @page{ size:A4; margin:20mm; }

        html,body{
            font-family: "DejaVu Sans", DejaVuSans, Arial, Helvetica, sans-serif;
            color:var(--ink);
            font-size:11px;
            line-height:1.45;
        }

        h1,h2,h3{ margin:0; }

        .letterhead{ display:table; width:100%; border-collapse:collapse; margin-bottom:6px; }
        .letterhead__text,.letterhead__logo{ display:table-cell; vertical-align:top; }
        .letterhead__text{ width:72%; padding-right:6px; line-height:1.35; }
        .letterhead__logo{ width:28%; text-align:right; padding-top:8px; }
        .lh-name{ font-size:13px; font-weight:700; letter-spacing:.005em; color:var(--accent); margin-bottom:1px; }
        .lh-sub{ font-size:10px; color:var(--muted); margin:0 0 2px 0; }
        .lh-row{ font-size:9.5px; color:var(--soft); line-height:1.3; margin:0; white-space:normal; }
        .sep{ padding:0 5px; color:#9ca3af; }
        .letterhead__logo img{ height:52px; width:auto; object-fit:contain; image-rendering:-webkit-optimize-contrast; margin-top:2px; }
        @media print{ .letterhead__logo img{ height:44px; } }

        .divider{ border:0; height:1px; background:#e5e7eb; margin:6px 0 8px; }
        .header{ display:flex; align-items:flex-start; justify-content:space-between; column-gap:0; margin:2px 0 10px; }
        .header__col{ display:flex; flex-direction:column; }
        .header__col--main{ flex:1 1 auto; min-width:0; }
        .title{ font-size:15px; font-weight:700; color:#0f172a; }
        .subtitle{ font-size:10px; color:var(--muted); margin-top:1px; }

        section{ margin-bottom:14px; page-break-inside:avoid; }
        h2{ font-size:11px; font-weight:800; color:var(--accent); text-transform:uppercase; letter-spacing:.05em; margin-bottom:6px; page-break-after:avoid; }

        table.meta{ width:100%; border-collapse:collapse; margin-bottom:8px; }
        table.meta th,
        table.meta td{ text-align:left; padding:3px 5px; vertical-align:top; line-height:1.35; }
        table.meta th{ width:24%; color:var(--muted); font-size:10px; font-weight:700; }
        table.meta td{ color:var(--ink); font-size:11px; }

        table.attendance{ width:100%; border-collapse:collapse; font-size:10.5px; }
        table.attendance thead th{
            background:#f3f4f6; color:#111827; text-transform:uppercase;
            font-size:9.5px; padding:4px 6px; border:1px solid #e5e7eb; letter-spacing:.03em;
        }
        table.attendance tbody td{ border:1px solid #e5e7eb; padding:4px 6px; }
        table.attendance tbody tr:nth-child(odd){ background:#fbfbfb; }
        table.attendance tbody tr{ page-break-inside:avoid; }
        table.attendance td:last-child{ word-break:break-word; white-space:pre-wrap; }
        table.attendance .text-center{ text-align:center; }

        .muted{ color:var(--soft); }
        .footer{ border-top:1px solid var(--line); padding-top:6px; font-size:9.5px; color:#6b7280; display:flex; justify-content:space-between; margin-top:16px; }

        .preview-toolbar{ display:flex; justify-content:flex-end; gap:6px; margin-bottom:8px; }
        .preview-toolbar a, .preview-toolbar button{
            display:inline-flex; align-items:center; gap:6px; padding:5px 10px;
            border-radius:999px; border:1px solid #d1d5db; background:#eef0f3;
            color:#111827; font-size:10px; font-weight:700; text-decoration:none; cursor:pointer;
        }
        .preview-toolbar a:hover, .preview-toolbar button:hover{ background:#e6e8eb; }

        @media print{
            .no-print{ display:none !important; }
            .divider{ height:1px; }
            a[href]{ color:inherit; text-decoration:none; }
            a[href]:after{ content:""; }
        }
    </style>
</head>
<body>
@php
    use Carbon\Carbon;
    use Carbon\CarbonInterface;
    use Illuminate\Contracts\Support\Arrayable;

    $previewMode = !empty($previewMode);
    $downloadUrl = $downloadUrl ?? null;

    $logoPath = public_path('image/pep-x-nobg.png');
    $logoExists = is_file($logoPath);
    $logoSrc = $logoExists
        ? ($previewMode ? asset('image/pep-x-nobg.png') : $logoPath)
        : null;
    $unitName = 'PT Pertamina EP Asset 4 Field Cepu';

    $timezoneName = 'Asia/Jakarta';
    $timezoneLabel = 'WIB';

    $formatDateTime = static function ($value) use ($timezoneName) {
        if ($value instanceof CarbonInterface) {
            return $value->copy()->setTimezone($timezoneName)->format('d/m/Y H:i');
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->setTimezone($timezoneName)->format('d/m/Y H:i');
        }

        if (is_string($value) && trim($value) !== '') {
            try {
                return Carbon::parse($value)->setTimezone($timezoneName)->format('d/m/Y H:i');
            } catch (\Throwable $exception) {
                return trim($value);
            }
        }

        return null;
    };

    $normalizeTimeValue = static function ($value) use ($timezoneName) {
        if ($value instanceof CarbonInterface) {
            return $value->copy()->setTimezone($timezoneName);
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->setTimezone($timezoneName);
        }

        if (is_string($value)) {
            $clean = trim($value);

            if ($clean === '' || $clean === '-') {
                return null;
            }

            try {
                return Carbon::parse($clean, $timezoneName)->setTimezone($timezoneName);
            } catch (\Throwable $exception) {
                return null;
            }
        }

        return null;
    };

    $thresholdBase = Carbon::createFromTime(7, 0, 0, $timezoneName);

    $resolveAttendanceStatus = static function ($row) use ($normalizeTimeValue, $thresholdBase) {
        if ($row instanceof Arrayable) {
            $row = $row->toArray();
        } elseif ($row instanceof \JsonSerializable) {
            $row = $row->jsonSerialize();
        }

        if ($row instanceof \ArrayAccess) {
            $row = (array) $row;
        }

        if (is_object($row)) {
            $row = (array) $row;
        }

        $clockIn = $normalizeTimeValue($row['clock_in'] ?? null);
        $clockOut = $normalizeTimeValue($row['clock_out'] ?? null);

        if (!$clockOut) {
            return 'Belum Keluar';
        }

        if (!$clockIn) {
            return 'Lengkap';
        }

        $threshold = $thresholdBase->copy()->setDate($clockIn->year, $clockIn->month, $clockIn->day);

        return $clockIn->gt($threshold) ? 'Terlambat' : 'Lengkap';
    };

    $generatedAtDisplay = $formatDateTime($generatedAt ?? null) ?? Carbon::now($timezoneName)->format('d/m/Y H:i');
    $exportedName = optional($exportedBy)->name ?? '-';
    $dateRange = (($filters['start'] ?? '') || ($filters['end'] ?? ''))
        ? trim(($filters['start'] ?? '-') . ' s/d ' . ($filters['end'] ?? '-'))
        : 'Tidak ditentukan';
    $searchTerm = $filters['search'] ?? '';
@endphp

@if($previewMode)
    <div class="preview-toolbar no-print">
        @if($downloadUrl)
            <a href="{{ $downloadUrl }}">Unduh PDF</a>
        @endif
        <button type="button" onclick="window.print()">Cetak</button>
    </div>
@endif

<div class="letterhead">
    <div class="letterhead__text">
        <div class="lh-name">PT Pertamina EP Asset 4 Field Cepu</div>
        <div class="lh-sub">ICT Field Cepu</div>
        <p class="lh-row">
            Jl. Gajah Mada Po Box. 1, Cepu - Blora<span class="sep">•</span>Jawa Tengah 58312
        </p>
        <p class="lh-row">
            Telp: 62 21 5290 0596<span class="sep">•</span>Fax: 62 296 421329<span class="sep">•</span>pep.pertamina.com
        </p>
    </div>
    <div class="letterhead__logo">
        @if($logoExists)
            <img src="{{ $logoSrc }}" alt="Logo {{ $unitName }}">
        @endif
    </div>
</div>

<hr class="divider">

<div class="header">
    <div class="header__col header__col--main">
        <div class="title">Laporan Kehadiran Pegawai</div>
        <div class="subtitle">Periode laporan: {{ $dateRange }}</div>
    </div>
</div>

<section>
    <h2>Informasi Laporan</h2>
    <table class="meta">
        <tr>
            <th>Dibuat pada</th>
            <td>{{ $generatedAtDisplay }} {{ $timezoneLabel }}</td>
            <th>Diekspor oleh</th>
            <td>{{ $exportedName }}</td>
        </tr>
        <tr>
            <th>Rentang Tanggal</th>
            <td>{{ $dateRange }}</td>
            <th>Pencarian</th>
            <td>{{ $searchTerm !== '' ? $searchTerm : 'Semua pegawai' }}</td>
        </tr>
    </table>
</section>

<section>
    <h2>Rincian Kehadiran</h2>
    <table class="attendance">
        <thead>
            <tr>
                <th style="width: 40px;">No</th>
                <th style="width: 110px;">Tanggal</th>
                <th>Nama</th>
                <th style="width: 100px;">Jam Masuk</th>
                <th style="width: 100px;">Jam Keluar</th>
                <th style="width: 120px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $index => $row)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $row['date_display'] ?? '-' }}</td>
                    <td>{{ $row['name'] ?? '-' }}</td>
                    <td class="text-center">{{ $row['clock_in'] ?? '-' }}</td>
                    <td class="text-center">{{ $row['clock_out'] ?? '-' }}</td>
                    <td>{{ $resolveAttendanceStatus($row) }}</td>
            </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center" style="padding: 16px;">
                        Tidak ada data absensi untuk filter yang diberikan.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</section>

<div class="footer">
    <div>Dicetak pada: {{ $generatedAtDisplay }} {{ $timezoneLabel }}</div>
    <div>Diekspor oleh: {{ $exportedName }}</div>
</div>
</body>
@if($previewMode)
<script>
    window.addEventListener('load', function () {
        const hasRows = {{ $rows->count() > 0 ? 'true' : 'false' }};
        if (hasRows && window === window.top) {
            window.print();
        }
    });

</script>
@endif
</html>
