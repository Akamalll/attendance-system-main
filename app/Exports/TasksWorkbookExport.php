<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Events\BeforeSheet;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TasksWorkbookExport implements WithMultipleSheets
{
    public function __construct(
        private readonly array $taskRows,
        private readonly array $detailRows,
        private readonly array $summary = [],
        private readonly array $filters = [],
        private readonly string $timezoneLabel = 'WIB',
        private readonly string $generatedAt = '',
        private readonly ?string $exportedBy = null,
    ) {}

    public function sheets(): array
    {
        return [
            new TasksSheet(
                $this->taskRows,
                $this->summary,
                $this->filters,
                $this->timezoneLabel,
                $this->generatedAt,
                $this->exportedBy
            ),
            new TaskDetailsSheet($this->detailRows),
        ];
    }
}

class TasksSheet implements
    FromCollection,
    WithHeadings,
    WithTitle,
    ShouldAutoSize,
    WithEvents,
    WithStyles,
    WithCustomStartCell
{
    public function __construct(
        private readonly array $rows,
        private readonly array $summary = [],
        private readonly array $filters = [],
        private readonly string $timezoneLabel = 'WIB',
        private readonly string $generatedAt = '',
        private readonly ?string $exportedBy = null,
    ) {}

    // ====== DATA ======
    public function collection(): Collection
    {
        return collect($this->rows);
    }

    public function headings(): array
    {
        // Hingga "Pembuat" saja
        return [
            'ID',
            'Nama',
            'Deskripsi Singkat',
            'Status',
            'Progress (%)',
            'Tanggal Dibuat',
            'Terakhir Diperbarui',
            'Tenggat',
            'PIC',
            'PIC Peminta',
            'Pembuat',
        ];
    }

    public function title(): string
    {
        return 'Tugas';
    }

    // ====== METADATA ======
    private function buildMetadataRows(): array
    {
        $meta = [];

        // Normalisasi tz → hanya "WIB"
        $tz = trim(preg_replace('/\s*\(.*\)$/', '', (string) $this->timezoneLabel)) ?: 'WIB';

        // Baris 1 (selalu tampil)
        $meta[] = [
            'Dibuat pada', $this->generatedAt,
            'Zona Waktu', $tz,
            'Diekspor oleh', $this->exportedBy ?: '-',
        ];

        // Baris 2 (Filter) → hanya jika ada isi
        $search = trim((string)($this->filters['search'] ?? ''));
        $status = trim((string)($this->filters['status'] ?? ''));
        $start  = $this->filters['start_date'] ?? null;
        $end    = $this->filters['end_date'] ?? null;
        $range  = (($start !== null && $start !== '') || ($end !== null && $end !== ''))
            ? trim(($start ?: '-') . ' s/d ' . ($end ?: '-'))
            : '';

        if ($search !== '' || $status !== '' || $range !== '') {
            $meta[] = [
                'Filter Pencarian', ($search !== '' ? $search : '-'),
                'Status', ($status !== '' ? $status : '-'),
                'Rentang Tanggal', ($range !== '' ? $range : '-'),
            ];
        }

        // Ringkasan (jika ada)
        if (!empty($this->summary)) {
            $meta[] = [
                'Total Tugas', $this->summary['total'] ?? 0,
                'Selesai', $this->summary['completed'] ?? 0,
                'Tertunda', $this->summary['pending'] ?? 0,
            ];
            $meta[] = [
                'Rata-rata Progres',
                isset($this->summary['average_progress']) ? ($this->summary['average_progress']).'%' : '0%',
                'Dibatalkan', $this->summary['canceled'] ?? 0,
                '', '',
            ];
        }

        return $meta;
    }

    private function metaRowsCount(): int
    {
        return count($this->buildMetadataRows());
    }

    public function startCell(): string
    {
        // Heading + data mulai setelah metadata + 1 spacer
        $row = $this->metaRowsCount() + 2;
        return "A{$row}";
    }

    // ====== STYLES & EVENTS ======
    public function styles(Worksheet $sheet)
    {
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);
        $sheet->getDefaultRowDimension()->setRowHeight(-1);
    }

    public function registerEvents(): array
    {
        return [
            BeforeSheet::class => function (BeforeSheet $event) {
                // Tulis metadata
                $meta = $this->buildMetadataRows();
                if (empty($meta)) return;

                $sheet = $event->sheet->getDelegate();
                $sheet->fromArray($meta, null, 'A1', true);

                $metaRows = count($meta);

                // Lebar kolom metadata
                $widths = ['A'=>18, 'B'=>28, 'C'=>18, 'D'=>22, 'E'=>18, 'F'=>28];
                foreach ($widths as $col => $w) { $sheet->getColumnDimension($col)->setWidth($w); }

                // Label style (A,C,E)
                foreach (['A','C','E'] as $col) {
                    $sheet->getStyle("{$col}1:{$col}{$metaRows}")->getFont()->setBold(true);
                    $sheet->getStyle("{$col}1:{$col}{$metaRows}")
                          ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F3F4F6');
                }
                // Nilai style (B,D,F)
                foreach (['B','D','F'] as $col) {
                    $sheet->getStyle("{$col}1:{$col}{$metaRows}")
                          ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                }

                // Row height + wrap
                for ($r=1; $r<=$metaRows; $r++) { $sheet->getRowDimension($r)->setRowHeight(20); }
                $sheet->getStyle("A1:F{$metaRows}")
                      ->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);

                // Border outline & inside
                $sheet->getStyle("A1:F{$metaRows}")
                      ->getBorders()->getOutline()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB('D1D5DB');
                $sheet->getStyle("A1:F{$metaRows}")
                      ->getBorders()->getInside()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E5E7EB');

                // ===== Logo pojok kanan “Tugas” =====
                // anchor di kolom terakhir heading (pojok kanan atas sheet)
                $lastCol = Coordinate::stringFromColumnIndex(count($this->headings()));
                $logoPath = public_path('image/pep-x-nobg.png');
                if (is_file($logoPath)) {
                    $drawing = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
                    $drawing->setPath($logoPath);
                    $drawing->setHeight(36);
                    $drawing->setCoordinates('J2');
                    $drawing->setOffsetX(2);
                    $drawing->setOffsetY(2);
                    $drawing->setWorksheet($sheet);

                    $sheet->getColumnDimension('J')->setWidth(20);
                    $sheet->getRowDimension(2)->setRowHeight(24);
                }
            },

            AfterSheet::class => function (AfterSheet $event) {
                $sheet      = $event->sheet->getDelegate();
                $metaRows   = $this->metaRowsCount();
                $startRow   = $metaRows + 2;     // heading
                $dataStart  = $startRow + 1;     // data pertama
                $colCount   = count($this->headings());
                $lastCol    = Coordinate::stringFromColumnIndex($colCount);
                $highestRow = $sheet->getHighestRow();

                // Heading style
                $sheet->getStyle("A{$startRow}:{$lastCol}{$startRow}")->getFont()->setBold(true);
                $sheet->getStyle("A{$startRow}:{$lastCol}{$startRow}")
                      ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("A{$startRow}:{$lastCol}{$startRow}")
                      ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F2F4F7');

                // Freeze + filter
                $sheet->freezePane('A'.($startRow + 1));
                $sheet->setAutoFilter("A{$startRow}:{$lastCol}{$highestRow}");

                // ===== Format angka — hanya rentang data =====
                if ($highestRow >= $dataStart) {
                    // E = Progress “angka mentah + %”
                    $sheet->getStyle("E{$dataStart}:E{$highestRow}")
                          ->getNumberFormat()->setFormatCode('0.00"%"');

                    // Tanggal: F,G,H
                    foreach (['F','G','H'] as $col) {
                        $sheet->getStyle("{$col}{$dataStart}:{$col}{$highestRow}")
                              ->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_DATE_YYYYMMDD2);
                    }
                }

                // Wrap kolom panjang (C = Deskripsi)
                foreach (['C'] as $col) {
                    $sheet->getStyle("{$col}{$dataStart}:{$col}{$highestRow}")
                          ->getAlignment()->setWrapText(true);
                }

                // Center beberapa kolom
                foreach (['D','E','F','G','H'] as $col) {
                    $sheet->getStyle("{$col}{$dataStart}:{$col}{$highestRow}")
                          ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                // Border halus & indent kecil
                $sheet->getStyle("A{$startRow}:{$lastCol}{$highestRow}")
                      ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_HAIR);

                for ($i = 1; $i <= $colCount; $i++) {
                    $column = Coordinate::stringFromColumnIndex($i);
                    $sheet->getStyle("{$column}{$dataStart}:{$column}{$highestRow}")
                          ->getAlignment()->setIndent(1);
                }

                // Print setup
                $sheet->getPageSetup()
                      ->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
                $sheet->getPageMargins()
                      ->setTop(0.5)->setRight(0.3)->setLeft(0.3)->setBottom(0.5);
            },
        ];
    }
}

class TaskDetailsSheet implements
    FromCollection,
    WithHeadings,
    WithTitle,
    ShouldAutoSize,
    WithEvents,
    WithStyles,
    WithCustomStartCell
{
    public function __construct(private readonly array $rows) {}

    public function collection(): Collection
    {
        return collect($this->rows);
    }

    public function headings(): array
    {
        return [
            'Jenis',
            'ID',
            'Task ID',
            'Judul/Deskripsi',
            'Status',
            'Tanggal',
            'Durasi',
            'Catatan',
            'Penanggung Jawab',
            'Lampiran',
        ];
    }

    public function title(): string
    {
        return 'Rincian';
    }

    public function startCell(): string
    {
        return 'A1';
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);
        $sheet->getDefaultRowDimension()->setRowHeight(-1);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet    = $event->sheet->getDelegate();
                $startRow = 1;
                $dataStart= 2;
                $colCount = count($this->headings());
                $lastCol  = Coordinate::stringFromColumnIndex($colCount);
                $lastRow  = $sheet->getHighestRow();

                // Heading style
                $sheet->getStyle("A{$startRow}:{$lastCol}{$startRow}")->getFont()->setBold(true);
                $sheet->getStyle("A{$startRow}:{$lastCol}{$startRow}")
                      ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("A{$startRow}:{$lastCol}{$startRow}")
                      ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F2F4F7');

                // Freeze + filter
                $sheet->freezePane('A2');
                $sheet->setAutoFilter("A{$startRow}:{$lastCol}{$lastRow}");

                // Format tanggal hanya untuk data (F)
                if ($lastRow >= $dataStart) {
                    $sheet->getStyle("F{$dataStart}:F{$lastRow}")
                          ->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_DATE_YYYYMMDD2);
                }

                // Wrap kolom panjang
                foreach (['D','H'] as $col) {
                    $sheet->getStyle("{$col}{$dataStart}:{$col}{$lastRow}")
                          ->getAlignment()->setWrapText(true);
                }

                // Center beberapa kolom
                foreach (['A','B','C','E','F','G','I'] as $col) {
                    $sheet->getStyle("{$col}{$startRow}:{$col}{$lastRow}")
                          ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                // Border halus
                $sheet->getStyle("A{$startRow}:{$lastCol}{$lastRow}")
                      ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_HAIR);

                // Print setup
                $sheet->getPageSetup()
                      ->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
                $sheet->getPageMargins()
                      ->setTop(0.5)->setRight(0.3)->setLeft(0.3)->setBottom(0.5);
            },
        ];
    }
}
