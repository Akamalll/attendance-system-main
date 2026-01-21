<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Events\BeforeSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class AttendanceExport implements
    FromCollection,
    WithHeadings,
    WithTitle,
    ShouldAutoSize,
    WithEvents,
    WithCustomStartCell
{
    public function __construct(
        private readonly Collection $rows,
        private readonly \DateTimeInterface $generatedAt,
        private readonly array $filters = [],
        private readonly string $timezoneLabel = 'WIB',
        private readonly ?string $exportedBy = null,
    ) {}

    public function collection(): Collection
    {
        return $this->rows->map(function (array $row) {
            return [
                $row['date_display'] ?? '-',
                $row['name'] ?? '-',
                $row['clock_in'] ?? '-',
                $row['clock_out'] ?? '-',
                $row['status'] ?? '-',
            ];
        });
    }

    public function headings(): array
    {
        return ['Tanggal', 'Nama', 'Jam Masuk', 'Jam Keluar', 'Status'];
    }

    public function title(): string
    {
        return 'Absensi';
    }

    public function startCell(): string
    {
        return 'A5';
    }

    public function registerEvents(): array
    {
        return [
            BeforeSheet::class => function (BeforeSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $sheet->setCellValue('A1', 'Dibuat pada');
                $sheet->setCellValue('B1', $this->generatedAt->format('d/m/Y H:i'));
                $sheet->setCellValue('C1', 'Zona Waktu');
                $sheet->setCellValue('D1', $this->timezoneLabel);
                $sheet->setCellValue('E1', 'Diekspor oleh');
                $sheet->setCellValue('F1', $this->exportedBy ?: '-');

                $period = ($this->filters['start'] ?? '') || ($this->filters['end'] ?? '')
                    ? trim(($this->filters['start'] ?? '-') . ' s/d ' . ($this->filters['end'] ?? '-'))
                    : '-';
                $search = $this->filters['search'] ?? '';
                $threshold = $this->filters['threshold'] ?? '';

                $sheet->setCellValue('A2', 'Rentang Tanggal');
                $sheet->setCellValue('B2', $period !== '' ? $period : '-');
                $sheet->setCellValue('C2', 'Pencarian');
                $sheet->setCellValue('D2', $search !== '' ? $search : '-');
                $sheet->setCellValue('E2', 'Ambang Telat');
                $sheet->setCellValue('F2', $threshold !== '' ? $threshold : '-');
            },
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);
                $sheet->getRowDimension(1)->setRowHeight(18);
                $sheet->getRowDimension(2)->setRowHeight(18);

                $sheet->mergeCells('A3:F3');
                $sheet->setCellValue('A3', 'Data Absensi');
                $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(12);
                $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $headerRange = 'A4:E4';
                $sheet->getStyle($headerRange)->getFont()->setBold(true);
                $sheet->getStyle($headerRange)
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getStyle($headerRange)
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('E0F2FE');

                $lastRow = $sheet->getHighestRow();
                if ($lastRow >= 5) {
                    $dataRange = "A4:E{$lastRow}";
                    $sheet->getStyle($dataRange)
                        ->getBorders()
                        ->getAllBorders()
                        ->setBorderStyle(Border::BORDER_HAIR);

                    $sheet->getStyle("C5:D{$lastRow}")
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    $sheet->getStyle("A5:A{$lastRow}")
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }
            },
        ];
    }
}
