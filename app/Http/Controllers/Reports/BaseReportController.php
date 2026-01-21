<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

abstract class BaseReportController extends Controller
{
    protected const DEFAULT_TASK_RANGE_DAYS = 30;
    protected const DEFAULT_ATTENDANCE_RANGE_DAYS = 7;
    protected const DEFAULT_LATE_THRESHOLD = '07:00';
    protected const TIMEZONE = 'Asia/Jakarta';
    protected const TIMEZONE_LABEL = 'WIB';

    protected function authorizeReports(): void
    {
        $user = Auth::user();
        $role = $user ? Str::lower(User::canonicalRole($user->role)) : null;

        if (! in_array($role, [User::ROLE_ADMIN, User::ROLE_HELPDESK], true)) {
            abort(403);
        }
    }

    /**
     * Handle report PDF preview/download flow.
     */
    protected function respondWithPdf(
        Request $request,
        string $view,
        array $baseData,
        string $routeName,
        array $routeParams,
        string $filePrefix,
        Carbon $generatedAt,
        array $downloadOverrides = []
    ) {
        $downloadQuery = $this->buildDownloadQuery($request, array_merge(['download' => 1], $downloadOverrides));

        $viewData = array_merge($baseData, [
            'generatedAt' => $generatedAt,
            'timezoneLabel' => self::TIMEZONE_LABEL,
            'exportedBy' => Auth::user(),
        ]);

        if (! $request->boolean('download')) {
            return view($view, array_merge($viewData, [
                'previewMode' => true,
                'downloadUrl' => route($routeName, array_merge($routeParams, $downloadQuery)),
            ]));
        }

        $pdf = Pdf::loadView($view, array_merge($viewData, [
            'previewMode' => false,
            'downloadUrl' => null,
        ]))->setPaper('a4', 'portrait');

        $fileName = sprintf('%s-%s.pdf', $filePrefix, $generatedAt->format('Ymd-Hi'));
        $response = $pdf->download($fileName);
        $response->headers->set('X-Export-Filename', $fileName);
        $response->headers->set('X-Generated-At', $generatedAt->format('c'));

        return $response;
    }

    protected function buildDownloadQuery(Request $request, array $overrides = []): array
    {
        $query = array_filter($request->query(), function ($value) {
            return $value !== null && $value !== '';
        });

        foreach ($overrides as $key => $value) {
            if ($value === null || $value === '') {
                unset($query[$key]);
                continue;
            }

            $query[$key] = $value;
        }

        return $query;
    }
}
