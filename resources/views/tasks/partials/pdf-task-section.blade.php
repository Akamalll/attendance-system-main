@php
    use App\Models\Task;
    use Carbon\Carbon;
    use Carbon\CarbonInterface;
    use Illuminate\Support\Collection;

    $historyCollection = $history instanceof Collection ? $history : collect($history);
    $subtaskCollection = $subtasks instanceof Collection ? $subtasks : collect($subtasks);

    $generatedByName = optional($generatedBy ?? null)->name ?? '-';
    $logoPath = public_path('image/pep-x-nobg.png');
    $logoExists = is_file($logoPath);
    $previewMode = $previewMode ?? false;
    $logoSrc = $logoExists
        ? ($previewMode ? asset('image/pep-x-nobg.png') : $logoPath)
        : null;
    $unitName = 'PT Pertamina EP Asset 4 Field Cepu';
    $timezoneLabel = 'WIB';

    $formatDateValue = static function ($value) {
        if ($value instanceof CarbonInterface) {
            return $value->format('d/m/Y H:i');
        }

        if (is_string($value) && trim($value) !== '') {
            try {
                return Carbon::parse($value)->format('d/m/Y H:i');
            } catch (\Throwable $exception) {
                return trim($value);
            }
        }

        return null;
    };

    $statusBadgeClass = match (Task::canonicalStatus($task->status)) {
        Task::STATUS_ON_PROGRESS => 'badge badge--progress',
        Task::STATUS_SELESAI => 'badge badge--success',
        Task::STATUS_CANCELED => 'badge badge--danger',
        default => 'badge badge--default',
    };

    $statusBadgeText = trim((string) ($statusLabel ?? ''));
    $shouldDisplayStatusBadge = $statusBadgeText !== '' && $statusBadgeText !== '-';

    $createdAtDisplay = $formatDateValue($createdAtDisplay ?? null);
    $updatedAtDisplay = $formatDateValue($updatedAtDisplay ?? null);
    $dueDateDisplay = $formatDateValue($dueDateDisplay ?? null);
    $canceledAtDisplay = $formatDateValue($canceledAtDisplay ?? null);

    $historyCollection = $historyCollection->map(function ($entry) use ($formatDateValue) {
        if (is_array($entry)) {
            $entry['timestamp'] = $formatDateValue($entry['timestamp'] ?? null);

            return $entry;
        }

        return $entry;
    });

    $subtaskCollection = $subtaskCollection->map(function ($entry) use ($formatDateValue) {
        if (is_array($entry)) {
            $entry['completed_at'] = $formatDateValue($entry['completed_at'] ?? null);

            return $entry;
        }

        return $entry;
    });

    $images = [];
    if (!empty($initialPhotoInline)) {
        $images[] = ['label' => 'Foto Awal Penugasan', 'src' => $initialPhotoInline, 'alt' => 'Foto awal tugas'];
    }
    if (!empty($completionPhotoInline)) {
        $images[] = ['label' => 'Foto Penyelesaian', 'src' => $completionPhotoInline, 'alt' => 'Foto penyelesaian tugas'];
    }
@endphp

@if(!empty($showPreviewToolbar) && !empty($previewMode))
    <div class="preview-toolbar no-print">
        <button type="button" onclick="window.print()">Cetak</button>
        @if(!empty($downloadUrl))
            <a href="{{ $downloadUrl }}">Unduh PDF</a>
        @endif
    </div>
@endif

<div class="letterhead">
    <div class="letterhead__text">
        <div class="lh-name">PT Pertamina EP Asset 4 Field Cepu</div>
        <div class="lh-sub">ICT Field Cepu</div>
        <p class="lh-row">
            Jl. Gajah Mada Po Box. 1, Cepu – Blora<span class="sep">•</span>Jawa Tengah 58312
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
        <div class="title">{{ $task->nama }}</div>
        <div class="subtitle">Nomor/ID Tugas: #{{ $task->id }}</div>
    </div>
    @if($shouldDisplayStatusBadge)
        <div class="header__col header__col--status">
            <div class="status-badge {{ $statusBadgeClass }}">{{ $statusBadgeText }}</div>
        </div>
    @endif
</div>

<section>
    <h2>Informasi Utama</h2>
    <table class="meta">
        <tr><th>PIC</th><td>{{ $picNames }}</td><th>PIC Peminta</th><td>{{ $task->pic_peminta ?: '-' }}</td></tr>
        <tr><th>Progres</th><td>{{ $progressPercent }}%</td><th>Tenggat</th><td>{{ $dueDateDisplay ?? '-' }}</td></tr>
        <tr><th>Pembuat</th><td>{{ $creatorName }}</td><th>Terakhir Diperbarui</th><td>{{ $updatedAtDisplay ?? '-' }}</td></tr>
        <tr><th>Tanggal Dibuat</th><td>{{ $createdAtDisplay ?? '-' }}</td><th>Status</th><td>{{ $statusLabel }}</td></tr>
        @if(!empty($cancelReason))
            <tr>
                <th>Alasan Pembatalan</th>
                <td colspan="3">
                    <div class="box" style="background:#fff;">
                        {!! nl2br(e($cancelReason)) !!}
                        @if(!empty($canceledAtDisplay))
                            <div class="muted" style="margin-top:4px;">Dibatalkan pada {{ $canceledAtDisplay }}</div>
                        @endif
                    </div>
                </td>
            </tr>
        @endif
    </table>
</section>

<section>
    <h2>Ringkasan Tugas</h2>
    <div class="box">{!! nl2br(e($task->deskripsi ?: 'Tidak ada deskripsi.')) !!}</div>
</section>

@if($historyCollection->isNotEmpty())
    <section>
        <h2>Riwayat Pelaporan</h2>
        <table class="plain">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Status dari</th>
                    <th>Status ke</th>
                    <th>Pengguna</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($historyCollection as $log)
                    <tr>
                        <td>{{ $log['timestamp'] ?? '-' }}</td>
                        <td>{{ $log['old_status'] }}</td>
                        <td>{{ $log['new_status'] }}</td>
                        <td>{{ $log['user'] ?? '-' }}</td>
                        <td>{{ $log['note'] ? e($log['note']) : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endif

<section>
    <h2>Subtugas</h2>
    @if($subtaskCollection->isEmpty())
        <p class="muted">Belum ada subtugas yang tercatat.</p>
    @else
        <table class="plain">
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Status</th>
                    <th>Selesai Pada</th>
                    <th>Penanggung Jawab</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($subtaskCollection as $item)
                    <tr>
                        <td>{{ $item['title'] }}</td>
                        <td>{{ $item['status'] }}</td>
                        <td>{{ $item['completed_at'] ?? '-' }}</td>
                        <td>{{ $item['pic'] ?? '-' }}</td>
                        <td>{{ $item['note'] ? e($item['note']) : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>

<section>
    <h2>Foto &amp; Lampiran</h2>
    @php $galleryClass = count($images) === 1 ? 'gallery gallery--single' : 'gallery'; @endphp
    @if(count($images) === 0)
        <p class="muted">Belum ada foto atau lampiran yang disertakan.</p>
    @else
        <div class="{{ $galleryClass }}">
            @foreach($images as $img)
                <div class="gallery-item">
                    <div class="image-caption">{{ $img['label'] }}</div>
                    <div class="image-preview">
                        <img src="{{ $img['src'] }}" alt="{{ $img['alt'] }}">
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</section>

<div class="footer">
    <div>Dicetak pada: {{ optional($generatedAt ?? null)->format('d/m/Y H:i') }} {{ $timezoneLabel ?? 'WIB' }}</div>
    <div>Diekspor oleh: {{ $generatedByName }}</div>
</div>
