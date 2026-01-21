@extends('layouts.dashboard')

@section('show_background_image', 'false')
@section('page_background_color', '#F6FAFF')

@section('content_wrapper_class', 'max-w-6xl')

@section('content')
<section class="space-y-6">
    <article class="overflow-hidden rounded-[14px] border border-blue-100 bg-white shadow-sm">
        <div class="px-4 pb-5 pt-4 md:px-6">
            <header class="mb-4 flex items-center justify-between">
                <h2 class="text-2xl font-semibold text-blue-900">Attendance Report</h2>
                <a href="{{ route('koor.reports.index') }}" class="inline-flex items-center gap-2 rounded-full border border-blue-200 px-4 py-2 text-sm font-semibold text-blue-600 transition hover:border-blue-300 hover:text-blue-700">
                    Back to Work Reports
                </a>
            </header>

            <form method="GET" class="rounded-2xl border border-blue-50 bg-blue-50/60 px-4 py-4">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
                    <label class="flex flex-col gap-1 text-sm">
                        <span class="text-xs font-semibold uppercase tracking-wide text-blue-700">Start Date</span>
                        <input
                            type="date"
                            name="attendance_start"
                            value="{{ $attendanceFilters['start'] }}"
                            class="h-9 rounded-lg border border-blue-200 bg-white px-3 text-sm text-slate-700 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-200" />
                    </label>
                    <label class="flex flex-col gap-1 text-sm">
                        <span class="text-xs font-semibold uppercase tracking-wide text-blue-700">End Date</span>
                        <input
                            type="date"
                            name="attendance_end"
                            value="{{ $attendanceFilters['end'] }}"
                            class="h-9 rounded-lg border border-blue-200 bg-white px-3 text-sm text-slate-700 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-200" />
                    </label>
                    <label class="flex flex-col gap-1 text-sm">
                        <span class="text-xs font-semibold uppercase tracking-wide text-blue-700">Search Name</span>
                        <input
                            type="search"
                            name="attendance_search"
                            value="{{ $attendanceFilters['search'] }}"
                            placeholder="Enter employee name"
                            class="h-9 rounded-lg border border-blue-200 bg-white px-3 text-sm text-slate-700 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-200" />
                    </label>
                </div>
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center rounded-full bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-200 focus-visible:ring-offset-1">
                        Apply Filters
                    </button>
                    <a
                        href="{{ route('koor.reports.attendance') }}"
                        class="inline-flex items-center justify-center rounded-full border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-200 focus-visible:ring-offset-1">
                        Reset
                    </a>
                    <a
                        href="{{ route('koor.reports.attendance.export_excel', array_filter($attendanceFilters['query'] ?? [], fn ($value) => $value !== null && $value !== '')) }}"
                        class="inline-flex items-center gap-2 rounded-full border border-emerald-300 bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200 focus-visible:ring-offset-1">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4h16v4H4z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6M9 16h6" />
                        </svg>
                        Excel
                    </a>
                    <button
                        type="button"
                        data-attendance-pdf-url="{{ route('koor.reports.attendance.export_pdf', array_filter($attendanceFilters['query'] ?? [], fn ($value) => $value !== null && $value !== '')) }}"
                        class="inline-flex items-center gap-2 rounded-full border border-blue-300 bg-blue-50 px-3 py-2 text-sm font-semibold text-blue-700 transition hover:bg-blue-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-200 focus-visible:ring-offset-1">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 16h8M8 12h4m7 8H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h7l7 7v8a1 1 0 0 1-1 1z" />
                        </svg>
                        PDF
                    </button>
                </div>
            </form>

            <div class="mt-5 overflow-x-auto">
                <table class="min-w-full table-auto text-sm text-slate-700">
                    <thead class="bg-blue-100 text-blue-800">
                        <tr>
                            <th class="px-3 py-3 text-center font-semibold uppercase tracking-wide">Date</th>
                            <th class="px-3 py-3 text-center font-semibold uppercase tracking-wide">Name</th>
                            <th class="px-3 py-3 text-center font-semibold uppercase tracking-wide">Clock In</th>
                            <th class="px-3 py-3 text-center font-semibold uppercase tracking-wide">Clock Out</th>
                            <th class="px-3 py-3 text-center font-semibold uppercase tracking-wide">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($attendanceRows as $row)
                            <tr class="border-b border-slate-100 hover:bg-slate-50 transition">
                                <td class="px-3 py-3 align-middle text-center">{{ $row['date_display'] }}</td>
                                <td class="px-3 py-3 align-middle text-center">{{ $row['name'] }}</td>
                                <td class="px-3 py-3 align-middle text-center">{{ $row['clock_in'] }}</td>
                                <td class="px-3 py-3 align-middle text-center">{{ $row['clock_out'] }}</td>
                                <td class="px-3 py-3 align-middle text-center">
                                    @php
                                        $statusLabel = trim($row['status'] ?? '-');
                                        $statusClass = 'text-slate-600';

                                      switch (strtolower($statusLabel)) {
                                          case 'lengkap':
                                              $statusLabel = 'Complete';
                                              $statusClass = 'font-semibold text-emerald-600';
                                              break;
                                          case 'terlambat':
                                              $statusLabel = 'Late';
                                              $statusClass = 'font-semibold text-red-600';
                                              break;
                                          case 'belum keluar':
                                              $statusLabel = 'Not Checked Out';
                                              $statusClass = 'font-semibold text-amber-600';
                                              break;
                                          default:
                                              $statusLabel = $statusLabel === '' ? '-' : $statusLabel;
                                              $statusClass = 'text-slate-600';
                                      }
                                    @endphp
                                    <span class="{{ $statusClass }}">{{ $statusLabel }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-3 py-6 text-center text-sm text-slate-500">
                                    No attendance records were found for the current filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </article>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-attendance-pdf-url]').forEach(function (trigger) {
        trigger.addEventListener('click', function () {
            const url = trigger.getAttribute('data-attendance-pdf-url');
            if (!url || url === '#') {
                return;
            }

            fetch(url, { credentials: 'same-origin' })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }
                    return response.text();
                })
                .then(function (html) {
                    const iframe = document.createElement('iframe');
                    iframe.style.position = 'fixed';
                    iframe.style.width = '0';
                    iframe.style.height = '0';
                    iframe.style.border = '0';
                    iframe.style.opacity = '0';
                    iframe.setAttribute('aria-hidden', 'true');
                    document.body.appendChild(iframe);

                    const iframeWindow = iframe.contentWindow;
                    const iframeDocument = iframe.contentDocument || iframeWindow.document;

                    let cleaned = false;
                    const handleParentFocus = function () {
                        cleanup();
                    };
                    const handleAfterPrint = function () {
                        setTimeout(cleanup, 250);
                    };
                    const cleanup = function () {
                        if (cleaned) {
                            return;
                        }
                        cleaned = true;
                        try {
                            iframeWindow.removeEventListener('afterprint', handleAfterPrint);
                        } catch (error) {
                            // ignore
                        }
                        window.removeEventListener('focus', handleParentFocus);
                        iframe.remove();
                    };

                    window.addEventListener('focus', handleParentFocus);

                    iframeWindow.addEventListener('afterprint', handleAfterPrint);

                    iframe.addEventListener('load', function () {
                        try {
                            iframeWindow.focus();
                            iframeWindow.print();
                        } catch (error) {
                            cleanup();
                            window.alert('Failed to open the print dialog automatically. Please try again.');
                        }
                    });

                    iframeDocument.open();
                    iframeDocument.write(html);
                    iframeDocument.close();

                    setTimeout(function () {
                        if (!cleaned) {
                            cleanup();
                        }
                    }, 120000);
                })
                .catch(function () {
                    window.alert('Failed to display the PDF preview.');
                });
        });
    });
});
</script>
@endpush
