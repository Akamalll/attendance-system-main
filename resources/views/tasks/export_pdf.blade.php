<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Laporan Tugas � {{ $task->nama }}</title>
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

    .letterhead{
      display:table; width:100%; border-collapse:collapse; margin-bottom:6px;
    }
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

    .header{ display:flex; align-items:flex-start; justify-content:space-between; column-gap:0; margin:2px 0 6px; }
    .header__col{ display:flex; flex-direction:column; }
    .header__col--main{ flex:1 1 72%; max-width:72%; min-width:0; }
    .header__col--main:only-child{ flex-basis:100%; max-width:100%; }
    .header__col--status{ flex:0 0 28%; max-width:28%; min-width:0; display:flex; flex-direction:row; justify-content:flex-end; align-items:flex-start; }
    .title{ font-size:15px; font-weight:700; color:#0f172a; }
    .subtitle{ font-size:10px; color:var(--muted); margin-top:1px; }
    .badge{
      display:inline-flex;
      align-items:center;
      justify-content:center;
      gap:4px;
      padding:1px 10px;
      min-height:18px;
      border-radius:999px;
      font-size:11px;
      font-weight:700;
      letter-spacing:.025em;
      text-transform:uppercase;
      line-height:1.2;
      color:#fff;
      background:#111827;
      border:1px solid #0f172a;
      white-space:nowrap;
    }
    .badge--default,
    .badge--progress,
    .badge--success,
    .badge--danger{
      background:#111827;
      border-color:#0f172a;
      color:#fff;
    }
    .status-badge{ margin-top:0; }

    section{ margin-bottom:14px; page-break-inside:avoid; }
    h2{ font-size:11px; font-weight:800; color:var(--accent); text-transform:uppercase; letter-spacing:.05em; margin-bottom:6px; page-break-after:avoid; }
    .box{ border:1px solid var(--line); border-radius:6px; padding:8px; background:var(--bg-soft); }
    .muted{ color:var(--soft); }

    table.meta{ width:100%; border-collapse:collapse; margin-bottom:8px; }
    table.meta th,
    table.meta td{ text-align:left; padding:3px 5px; vertical-align:top; line-height:1.35; }
    table.meta th{ width:24%; color:var(--muted); font-size:10px; font-weight:700; }
    table.meta td{ color:var(--ink); font-size:11px; }

    table.plain{ width:100%; border-collapse:collapse; font-size:10.5px; }
    table.plain thead th{
      background:#f3f4f6; color:#111827; text-transform:uppercase;
      font-size:9.5px; padding:4px 6px; border:1px solid #e5e7eb; letter-spacing:.03em;
    }
    table.plain tbody td{ border:1px solid #e5e7eb; padding:4px 6px; }
    table.plain tbody tr:nth-child(odd){ background:#fbfbfb; }
    table.plain tbody tr{ page-break-inside:avoid; }
    table.plain td:last-child{ word-break:break-word; white-space:pre-wrap; }

    .gallery{ font-size:0; }
    .gallery-item{ display:inline-block; width:48.8%; margin:0 0 8px 0; vertical-align:top; font-size:11px; page-break-inside:avoid; }
    .gallery--single .gallery-item{ width:100%; }
    .image-caption{ font-weight:600; margin-bottom:4px; }
    .image-preview{ border:1px solid #e5e7eb; border-radius:6px; padding:4px; display:block; background:#fff; }
    .image-preview img{ width:100%; height:auto; max-height:180px; object-fit:contain; display:block; }

    .preview-toolbar{ display:flex; justify-content:flex-end; gap:6px; margin-bottom:8px; }
    .preview-toolbar a, .preview-toolbar button{
      display:inline-flex; align-items:center; gap:6px; padding:5px 10px;
      border-radius:999px; border:1px solid #d1d5db; background:#eef0f3;
      color:#111827; font-size:10px; font-weight:700; text-decoration:none; cursor:pointer;
    }
    .preview-toolbar a:hover, .preview-toolbar button:hover{ background:#e6e8eb; }

    .footer{ border-top:1px solid var(--line); padding-top:6px; font-size:9.5px; color:#6b7280; display:flex; justify-content:space-between; margin-top:16px; }

    @media print{
      .no-print{ display:none !important; }
      .divider{ height:1px; }
      a[href]{ color:inherit; text-decoration:none; }
      .image-preview{ border-color:#e5e7eb; }
      a[href]:after{ content:""; }
    }
  </style>
</head>
<body>
@include('tasks.partials.pdf-task-section', [
  'task' => $task,
  'statusLabel' => $statusLabel,
  'progressPercent' => $progressPercent,
  'picNames' => $picNames,
  'creatorName' => $creatorName,
  'history' => $history,
  'subtasks' => $subtasks,
  'initialPhotoInline' => $initialPhotoInline,
  'completionPhotoInline' => $completionPhotoInline,
  'createdAtDisplay' => $createdAtDisplay,
  'updatedAtDisplay' => $updatedAtDisplay,
  'dueDateDisplay' => $dueDateDisplay,
  'canceledAtDisplay' => $canceledAtDisplay,
  'completionNote' => $completionNote,
  'cancelReason' => $cancelReason,
  'generatedAt' => $generatedAt,
  'timezoneLabel' => $timezoneLabel ?? 'WIB',
  'generatedBy' => $generatedBy ?? null,
  'previewMode' => $previewMode ?? false,
  'downloadUrl' => $downloadUrl ?? null,
  'showPreviewToolbar' => true,
])

@if(!empty($previewMode))
<script>window.onload=function(){ window.print(); };</script>
@endif
</body>
</html>
