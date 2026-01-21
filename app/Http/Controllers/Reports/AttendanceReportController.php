<?php

namespace App\Http\Controllers\Reports;

use App\Exports\AttendanceExport;
use App\Models\Absensi;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

class AttendanceReportController extends BaseReportController
{
    public function index(Request $request)
    {
        $this->authorizeReports();

        [$filters, $query] = $this->resolveAttendanceFilters($request);
        $attendanceRows = $this->loadAttendanceRows($query);

        return view('koor.exports.reports_attendance', [
            'attendanceRows' => $attendanceRows,
            'attendanceFilters' => $filters,
        ]);
    }

    public function exportAttendanceExcel(Request $request)
    {
        $this->authorizeReports();

        [$filters, $query] = $this->resolveAttendanceFilters($request);
        $rows = $this->collectAttendanceForExport($query);
        if ($rows->isEmpty()) {
            return back()->with('error', 'No attendance records matched the current filters.');
        }

        $generatedAt = now(self::TIMEZONE);
        $export = new AttendanceExport(
            $rows,
            $generatedAt,
            $filters,
            self::TIMEZONE_LABEL,
            Auth::user()?->name
        );

        $fileName = sprintf('laporan-absensi-%s.xlsx', $generatedAt->format('Ymd-Hi'));
        return Excel::download($export, $fileName, ExcelFormat::XLSX);
    }

    public function exportAttendancePdf(Request $request)
    {
        $this->authorizeReports();

        [$filters, $query] = $this->resolveAttendanceFilters($request);
        $rows = $this->collectAttendanceForExport($query);
        if ($rows->isEmpty()) {
            return back()->with('error', 'No attendance records matched the current filters.');
        }

        $generatedAt = now(self::TIMEZONE);
        return $this->respondWithPdf(
            $request,
            'reports.exports.attendance-pdf',
            [
                'rows' => $rows,
                'filters' => $filters,
            ],
            'koor.reports.attendance.export_pdf',
            [],
            'laporan-absensi',
            $generatedAt
        );
    }

    private function resolveAttendanceFilters(Request $request): array
    {
        $tz = self::TIMEZONE;
        $endInput = trim((string) $request->query('attendance_end', ''));
        $startInput = trim((string) $request->query('attendance_start', ''));
        $search = trim((string) $request->query('attendance_search', ''));

        $end = $this->parseAttendanceDate($endInput, true);
        $start = $this->parseAttendanceDate($startInput, false);

        if (! $start && ! $end) {
            $end = now($tz)->endOfDay();
            $start = $end->copy()->subDays(self::DEFAULT_ATTENDANCE_RANGE_DAYS)->startOfDay();
        } elseif ($start && $end && $start->greaterThan($end)) {
            [$start, $end] = [$end->copy()->subDays(self::DEFAULT_ATTENDANCE_RANGE_DAYS)->startOfDay(), $start->copy()->endOfDay()];
        } elseif ($start && ! $end) {
            $end = $start->copy()->addDays(self::DEFAULT_ATTENDANCE_RANGE_DAYS)->endOfDay();
        } elseif (! $start && $end) {
            $start = $end->copy()->subDays(self::DEFAULT_ATTENDANCE_RANGE_DAYS)->startOfDay();
        }

        $filters = [
            'start' => optional($start)->toDateString(),
            'end' => optional($end)->toDateString(),
            'search' => $search,
            'threshold' => self::DEFAULT_LATE_THRESHOLD,
            'query' => [
                'attendance_start' => optional($start)->toDateString(),
                'attendance_end' => optional($end)->toDateString(),
                'attendance_search' => $search,
            ],
        ];

        $query = Absensi::query()
            ->with('user:id,name')
            ->when($start, fn ($builder) => $builder->whereDate('tanggal_absen', '>=', $start->toDateString()))
            ->when($end, fn ($builder) => $builder->whereDate('tanggal_absen', '<=', $end->toDateString()))
            ->when($search !== '', function ($builder) use ($search) {
                $searchLower = Str::lower($search);
                $builder->whereHas('user', function ($userQuery) use ($searchLower) {
                    $userQuery->whereRaw('LOWER(name) LIKE ?', ["%{$searchLower}%"]);
                });
            })
            ->orderByDesc('tanggal_absen')
            ->orderBy('jam_masuk');

        return [$filters, $query];
    }

    private function loadAttendanceRows($query): Collection
    {
        $builder = clone $query;
        return $builder
            ->limit(200)
            ->get()
            ->map(fn (Absensi $row) => $this->formatAttendanceRow($row));
    }

    private function collectAttendanceForExport($query): Collection
    {
        $builder = clone $query;
        return $builder
            ->get()
            ->map(fn (Absensi $row) => $this->formatAttendanceRow($row));
    }

    private function formatAttendanceRow(Absensi $row): array
    {
        $tz = self::TIMEZONE;
        $date = $row->tanggal_absen ? Carbon::parse($row->tanggal_absen, $tz) : null;

        $clockIn = $row->jam_masuk ? substr($row->jam_masuk, 0, 5) : null;
        $clockOut = $row->jam_keluar ? substr($row->jam_keluar, 0, 5) : null;

        $status = 'Not checked in';
        if ($clockIn && $clockOut) {
            $status = 'Completed';
        } elseif ($clockIn) {
            $status = 'Not checked out';
        }

        return [
            'date_iso' => optional($date)->toDateString(),
            'date_display' => optional($date)->format('d/m/Y') ?? '-',
            'name' => $row->user?->name ?? 'Unknown',
            'clock_in' => $clockIn ?? '-',
            'clock_out' => $clockOut ?? '-',
            'status' => $status,
            'raw' => $row,
        ];
    }

    private function parseAttendanceDate(?string $value, bool $endOfDay = false): ?Carbon
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        try {
            $date = Carbon::parse($value, self::TIMEZONE);
        } catch (\Throwable $exception) {
            return null;
        }

        return $endOfDay ? $date->endOfDay() : $date->startOfDay();
    }
}
