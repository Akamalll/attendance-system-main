<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Photo;
use App\Models\PresenceSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PresenceController extends Controller
{
    /** Default timezone & late threshold fallback */
    private const TZ = 'Asia/Jakarta';
    private const LATE_THRESHOLD = '08:00'; // HH:MM

    /**
     * Return per-user averaged face embeddings for recognition.
     * Response: [{ user_id, name, embedding: number[], photo_path }]
     */
    public function embeddings()
    {
        $photos = Photo::query()
            ->select(['user_id', 'embedding', 'path'])
            ->with(['user:id,name'])
            ->get()
            ->groupBy('user_id');

        $result = [];
        foreach ($photos as $userId => $items) {
            $sum = [];
            $count = 0;
            $samplePath = null;

            foreach ($items as $photo) {
                $emb = json_decode($photo->embedding, true);
                if (is_array($emb)) {
                    if (empty($sum)) {
                        $sum = array_fill(0, count($emb), 0.0);
                    }
                    foreach ($emb as $i => $v) {
                        $sum[$i] += floatval($v);
                    }
                    $count++;
                    if ($samplePath === null) {
                        $samplePath = $photo->path;
                    }
                }
            }

            if ($count > 0) {
                $avg = array_map(fn ($v) => $v / $count, $sum);
                $user = optional($items->first()->user);
                $result[] = [
                    'user_id'    => (int) $userId,
                    'name'       => $user?->name ?? ('User ' . $userId),
                    'embedding'  => $avg,
                    'photo_path' => $samplePath,
                ];
            }
        }

        return response()->json($result);
    }

    /**
     * Mark presence for recognized user. If today's record exists without jam_masuk, set it.
     * Else if jam_keluar is empty, set it. Returns the Absensi row and status.
     */
    public function mark(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);

        $settings = $this->resolveSettings();
        $timezone = $settings->timezone ?? self::TZ;

        $userId = (int) $validated['user_id'];
        $user = User::find($userId);

        if ($user && ! $user->is_active) {
            return response()->json([
                'status'  => 'inactive',
                'message' => 'This account is not active yet. Please contact your administrator.',
                'user'    => [
                    'id'   => $user->id,
                    'name' => $user->name,
                ],
            ], 403);
        }

        $now = now($timezone);
        $today = $now->toDateString();

        $absensi = Absensi::firstOrCreate(
            ['user_id' => $userId, 'tanggal_absen' => $today],
            ['jam_masuk' => null, 'jam_keluar' => null]
        );

        $nowTime = $now->format('H:i:s');
        $status  = 'info';

        if (empty($absensi->jam_masuk)) {
            $absensi->jam_masuk = $nowTime;
            $status = 'Checked in';
        } elseif (empty($absensi->jam_keluar)) {
            $absensi->jam_keluar = $nowTime;
            $status = 'Checked out';
        } else {
            $status = 'Completed';
        }

        $absensi->save();

        return response()->json([
            'status' => $status,
            'absensi' => [
                'user_id'    => $userId,
                'name'       => $user?->name,
                'tanggal'    => $absensi->tanggal_absen,
                'jam_masuk'  => $absensi->jam_masuk,
                'jam_keluar' => $absensi->jam_keluar,
            ],
        ]);
    }

    /**
     * List today's attendance rows for table rendering.
     */
    public function today()
    {
        $settings = $this->resolveSettings();
        $today = now($settings->timezone ?? self::TZ)->toDateString();

        $rows = Absensi::with('user:id,name')
            ->whereDate('tanggal_absen', $today)
            ->orderBy('tanggal_absen', 'asc')
            ->orderBy('jam_masuk', 'asc')
            ->orderBy('updated_at', 'asc')
            ->get()
            ->map(fn ($a) => $this->formatAttendanceRow($a, $settings));

        return response()->json($rows);
    }

    /**
     * List all attendance rows for table rendering (no date filter).
     */
    public function all()
    {
        $settings = $this->resolveSettings();

        $rows = Absensi::with('user:id,name')
            ->orderBy('tanggal_absen', 'asc')
            ->orderBy('jam_masuk', 'asc')
            ->orderBy('updated_at', 'asc')
            ->get()
            ->map(fn ($a) => $this->formatAttendanceRow($a, $settings));

        return response()->json($rows);
    }

    /**
     * Attendance statistics per day (counts from absensi table).
     * Query params (optional):
     *   from=YYYY-MM-DD, to=YYYY-MM-DD, threshold=HH:MM (default 08:00)
     * Returns: [{ tanggal: 'd-m-Y', total: int, ontime: int, late: int }]
     */
    public function stats(Request $request)
    {
        $settings = $this->resolveSettings();
        $tz       = $settings->timezone ?? self::TZ;
        $to       = $request->query('to');
        $from     = $request->query('from');
        // Support both `threshold` and `late_threshold` query names
        $threshold = $request->query(
            'threshold',
            $request->query('late_threshold', $this->lateThresholdValue($settings))
        );

        $start = $from ? Carbon::parse($from, $tz) : now($tz);
        $end   = $to   ? Carbon::parse($to, $tz)   : $start->copy()->addDays(13);
        if ($end->lessThan($start)) {
            $end = $start->copy()->addDays(13);
        }

        $rows = Absensi::query()
            ->select(['tanggal_absen', 'jam_masuk'])
            ->whereBetween('tanggal_absen', [$start->toDateString(), $end->toDateString()])
            ->orderBy('tanggal_absen', 'asc')
            ->get();

        $bucket = [];
        foreach ($rows as $r) {
            $dt     = Carbon::parse($r->tanggal_absen, $tz);
            $keyIso = $dt->format('Y-m-d');
            $label  = $dt->format('d-m-Y');

            if (! isset($bucket[$keyIso])) {
                $bucket[$keyIso] = ['tanggal' => $label, 'total' => 0, 'ontime' => 0, 'late' => 0];
            }

            $bucket[$keyIso]['total']++;

            $jam = $r->jam_masuk ?: null;
            if ($jam !== null && substr($jam, 0, 5) > $threshold) {
                $bucket[$keyIso]['late']++;
            } else {
                $bucket[$keyIso]['ontime']++;
            }
        }

        $period = new \DatePeriod($start, new \DateInterval('P1D'), $end->copy()->addDay());
        foreach ($period as $d) {
            $keyIso = $d->format('Y-m-d');
            if (! isset($bucket[$keyIso])) {
                $bucket[$keyIso] = ['tanggal' => $d->format('d-m-Y'), 'total' => 0, 'ontime' => 0, 'late' => 0];
            }
        }

        ksort($bucket);
        return response()->json(array_values($bucket));
    }

    /** ---- Settings Page ---- */

    public function settings()
    {
        $user = Auth::user();
        if (! $user || User::canonicalRole($user->role) !== User::ROLE_ADMIN) {
            abort(403);
        }

        $settings = $this->resolveSettings();

        return view('presence.settings', [
            'settings'   => $settings,
            'formValues' => $this->settingsFormValues($settings),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $user = Auth::user();
        if (! $user || User::canonicalRole($user->role) !== User::ROLE_ADMIN) {
            abort(403);
        }

        $validated = $request->validate([
            'timezone'        => 'required|string|max:64',
            'late_threshold'  => 'required|date_format:H:i',
        ]);

        $settings = $this->resolveSettings();
        $settings->fill([
            'timezone'        => $validated['timezone'],
            'late_threshold'  => $this->toTime($validated['late_threshold']),
        ])->save();

        return redirect()
            ->route('presence.settings')
            ->with('success', 'Presence settings updated successfully.');
    }

    /** ---- Helpers ---- */

    private function resolveSettings(): PresenceSetting
    {
        return PresenceSetting::query()->firstOrCreate([], [
            'timezone'        => self::TZ,
            'check_in_start'  => '07:30:00',
            'check_in_end'    => '09:00:00',
            'check_out_start' => '16:00:00',
            'check_out_end'   => '20:00:00',
            'late_threshold'  => self::LATE_THRESHOLD . ':00',
        ]);
    }

    private function toTime(string $value): string
    {
        return Carbon::createFromFormat('H:i', $value)->format('H:i:00');
    }

    private function lateThresholdValue(?PresenceSetting $settings = null): string
    {
        $value = $settings?->late_threshold;
        return $value ? substr($value, 0, 5) : self::LATE_THRESHOLD;
    }

    private function settingsFormValues(PresenceSetting $settings): array
    {
        return [
            'timezone'        => $settings->timezone ?? self::TZ,
            'check_in_start'  => substr((string) $settings->check_in_start, 0, 5),
            'check_in_end'    => substr((string) $settings->check_in_end, 0, 5),
            'check_out_start' => substr((string) $settings->check_out_start, 0, 5),
            'check_out_end'   => substr((string) $settings->check_out_end, 0, 5),
            'late_threshold'  => $this->lateThresholdValue($settings),
        ];
    }

    private function formatAttendanceRow(Absensi $a, PresenceSetting $settings): array
    {
        $tanggal = $a->tanggal_absen ? Carbon::parse($a->tanggal_absen)->format('d-m-Y') : '';
        $masuk   = $a->jam_masuk ? substr($a->jam_masuk, 0, 5) : '';
        $keluar  = $a->jam_keluar ? substr($a->jam_keluar, 0, 5) : '';

        return [
            'name'       => $a->user?->name ?? ('User ' . $a->user_id),
            'tanggal'    => $tanggal,
            'jam_masuk'  => $masuk,
            'jam_keluar' => $keluar,
            'status'     => $a->jam_masuk && $a->jam_keluar
                                ? 'Completed'
                                : ($a->jam_masuk ? 'In progress' : 'Checked out'),
        ];
    }
}
