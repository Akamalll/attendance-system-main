<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    private const ROLE_ADMIN    = User::ROLE_ADMIN;
    private const ROLE_HELPDESK = User::ROLE_HELPDESK;
    private const ROLE_USER     = User::ROLE_USER;

    /**
     * Pilihan role yang bisa dipilih di UI.
     * Catatan: "User" TIDAK disimpan sebagai role — kategori user = semua role non-manajerial.
     *
     * @var array<string, string>
     */
    private array $roleOptions = [
        self::ROLE_ADMIN    => 'Admin',
        self::ROLE_HELPDESK => 'Helpdesk',
        self::ROLE_USER     => 'User',
    ];

    public function index(Request $request)
    {
        $search     = trim((string) $request->query('search', ''));
        $roleFilter = Str::lower((string) $request->query('role', ''));

        $query = User::query();

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder
                    ->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('divisi', 'like', '%' . $search . '%');
            });
        }

        if ($roleFilter !== '' && array_key_exists($roleFilter, $this->roleOptions)) {
            $query->whereRaw('LOWER(role) = ?', [$roleFilter]);
        }

        $users = $query->orderBy('name')->paginate(12)->withQueryString();

        // Breakdown per role (distandarkan ke lower untuk konsistensi)
        $roleCountsRaw = User::query()
            ->selectRaw('LOWER(role) as normalized_role, COUNT(*) as total')
            ->groupBy('normalized_role')
            ->pluck('total', 'normalized_role');

        $roleCounts = collect();
        foreach ($roleCountsRaw as $rawRole => $count) {
            $canonical = User::canonicalRole($rawRole);
            $roleCounts[$canonical] = ($roleCounts[$canonical] ?? 0) + (int) $count;
        }

        $totalUsers = (int) $roleCounts->sum();

        // Manajerial = admin + helpdesk; Regular = selain keduanya (kategori)
        $managerialRoles = [self::ROLE_ADMIN, self::ROLE_HELPDESK];
        $managerialTotal = 0;
        foreach ($managerialRoles as $role) {
            $managerialTotal += (int) ($roleCounts[$role] ?? 0);
        }
        $regularTotal = max(0, $totalUsers - $managerialTotal);

        $stats = [
            'total'      => $totalUsers,
            'managerial' => $managerialTotal,
            'regular'    => $regularTotal, // kategori "user biasa"
        ];

        // Breakdown yang ditampilkan di UI untuk setiap pilihan eksplisit
        $roleBreakdown = [];
        foreach ($this->roleOptions as $role => $label) {
            $roleBreakdown[$role] = (int) ($roleCounts[$role] ?? 0);
        }

        $recentUsers = User::latest()
            ->take(5)
            ->get(['id', 'name', 'email', 'role', 'created_at']);

        $filters = [
            'search' => $search,
            'role'   => $roleFilter,
        ];

        return view('superadmin.users.index', [
            'users'         => $users,
            'stats'         => $stats,
            'recentUsers'   => $recentUsers,
            'filters'       => $filters,
            'roleOptions'   => $this->roleOptions,
            'roleBreakdown' => $roleBreakdown,
        ]);
    }

    public function create()
    {
        return view('superadmin.users.create', [
            'roleOptions' => $this->roleOptions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role'     => ['required', Rule::in(array_keys($this->roleOptions))],
            'divisi'   => ['nullable', 'string', 'max:255'],
        ]);

        User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'role'     => $this->mapToStoredRole($data['role']),
            'divisi'   => $data['divisi'] ?? null,
            'is_active' => false,
        ]);

        return redirect()
            ->route('superadmin.users.index')
            ->with('success', 'New user created successfully.');
    }

    public function show(User $user)
    {
        return view('superadmin.users.show', compact('user'));
    }

    public function edit(User $user)
    {
        return view('superadmin.users.edit', [
            'user'        => $user,
            'roleOptions' => $this->roleOptions,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'role'     => ['required', Rule::in(array_keys($this->roleOptions))],
            'password' => ['nullable', 'string', 'min:8'],
            'divisi'   => ['nullable', 'string', 'max:255'],
        ]);

        $payload = [
            'name'   => $data['name'],
            'email'  => $data['email'],
            'role'   => $this->mapToStoredRole($data['role']),
            'divisi' => $data['divisi'] ?? null,
        ];

        if (!empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        // ====== Kebijakan Administrator Asli (root admin) ======
        // Bila target adalah Administrator dan bukan diri sendiri:
        if ($this->isAdministrator($user) && !$request->user()->is($user)) {
            // Hanya root admin yang boleh menurunkan Administrator lain
            if (!$this->isRootAdmin($request->user())) {
                // Bila bukan root admin, larang *semua* perubahan yang menurunkan admin lain
                if (Str::lower(User::canonicalRole($payload['role'])) !== self::ROLE_ADMIN) {
                    return back()->with('error', 'Only the Root Administrator may demote an Administrator.');
                }
            }

            // Tidak boleh menurunkan Administrator Asli
            if ($this->isRootAdmin($user) && Str::lower(User::canonicalRole($payload['role'])) !== self::ROLE_ADMIN) {
                return back()->with('error', 'Cannot demote the Root Administrator.');
            }
        }

        // Cegah kehilangan admin terakhir (kalau target dari admin → non-admin)
        if ($this->preventLosingLastAdministrator($user, $payload['role'])) {
            return back()->with('error', 'Cannot change the role of the last Administrator.');
        }

        $user->update($payload);

        return redirect()
            ->route('superadmin.users.index')
            ->with('success', 'User updated successfully.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        // Cegah self-delete dari halaman ini (flow khusus saja)
        if ($request->user()->is($user)) {
            if ($this->isAdministrator($user) && $this->administratorCount() <= 1) {
                return back()->with('error', 'The last Administrator cannot delete their own account.');
            }
            return back()->with('error', 'You cannot delete your own account from this page.');
        }

        // Larang hapus Administrator Asli oleh siapa pun
        if ($this->isRootAdmin($user)) {
            return back()->with('error', 'The Root Administrator account cannot be deleted.');
        }

        // Jika target adalah administrator non-root → hanya root admin yang boleh menghapus
        if ($this->isAdministrator($user) && !$this->isRootAdmin($request->user())) {
            return back()->with('error', 'Only the Root Administrator may delete an Administrator.');
        }

        // Tetap proteksi admin terakhir
        if ($this->isAdministrator($user) && $this->administratorCount() <= 1) {
            return back()->with('error', 'Cannot delete the last Administrator.');
        }

        $user->delete();

        return redirect()
            ->route('superadmin.users.index')
            ->with('success', 'User deleted successfully.');
    }

    public function promote(User $user): RedirectResponse
    {
        $currentRole = Str::lower($user->role);

        if ($currentRole === self::ROLE_ADMIN) {
            return back()->with('error', 'This user is already an Admin.');
        }

        if ($currentRole === self::ROLE_HELPDESK) {
            return back()->with('info', 'This user is already a Helpdesk.');
        }

        $user->update(['role' => self::ROLE_HELPDESK]);

        return back()->with('success', 'User promoted to Helpdesk.');
    }

    /**
     * Menurunkan Koordinator ke role fungsional (kategori "user biasa").
     * Pilihan target role harus salah satu dari regular roles (bukan admin/koor).
     */
    public function demote(Request $request, User $user): RedirectResponse
    {
        if (Str::lower(User::canonicalRole($user->role)) !== self::ROLE_HELPDESK) {
            return back()->with('error', 'This user does not have the Helpdesk role.');
        }

        // validasi target role reguler (kategori user)
        $regularKeys = $this->regularRoleKeys(); // e.g. ['user']

        if (empty($regularKeys)) {
            return back()->with('error', 'No functional roles are available to select.');
        }

        if (count($regularKeys) === 1 && !$request->has('to_role')) {
            $targetKey = $regularKeys[0];
        } else {
            $data = $request->validate([
                'to_role' => ['required', Rule::in($regularKeys)],
            ]);
            $targetKey = $data['to_role'];
        }

        $user->update(['role' => $this->mapToStoredRole($targetKey)]);

        $label = $this->roleOptions[$targetKey] ?? Str::headline($targetKey);

        return back()->with('success', 'User demoted to functional role: ' . $label . '.');
        // Catatan: kalau kamu ingin root admin-only untuk demote helpdesk, tambahkan guard seperti di changeRole().
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->with('error', 'You cannot deactivate your own account from this page.');
        }

        if ($this->isRootAdmin($user)) {
            return back()->with('error', 'The Root Administrator account cannot be deactivated.');
        }

        $newStatus = ! (bool) $user->is_active;

        if (! $newStatus && $this->isAdministrator($user) && $this->administratorCount() <= 1) {
            return back()->with('error', 'Cannot deactivate the last Administrator.');
        }

        $user->update(['is_active' => $newStatus]);

        return back()->with('success', $newStatus ? 'Account activated successfully.' : 'Account deactivated successfully.');
    }

    public function updatePassword(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($data['password']),
        ]);

        return back()->with('success', 'Account password updated successfully.');
    }

    public function changeRole(Request $request, User $user)
    {
        $errorResponse = function (string $message, int $status = 422) use ($request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], $status);
            }

            return back()->with('error', $message);
        };

        if ($request->user()->is($user)) {
            return $errorResponse('You cannot change your own account role from this page.', 403);
        }

        $data = $request->validate([
            'role'   => ['required', Rule::in(array_keys($this->roleOptions))],
            'divisi' => ['nullable', 'string', 'max:255'],
        ]);

        $requestedRoleKey = Str::lower($data['role']);
        $role = $this->mapToStoredRole($data['role']);

        // ====== Kebijakan Administrator Asli (root admin) ======
        if ($this->isAdministrator($user)) {
            // Perubahan terhadap admin lain (bukan diri sendiri) → hanya root admin boleh menurunkan
            if (!$this->isRootAdmin($request->user()) && $role !== self::ROLE_ADMIN) {
                return $errorResponse('Only the Root Administrator may demote an Administrator.', 403);
            }
            // Tidak boleh menurunkan root admin
            if ($this->isRootAdmin($user) && $role !== self::ROLE_ADMIN) {
                return $errorResponse('Cannot demote the Root Administrator.', 403);
            }
        }

        if ($this->preventLosingLastAdministrator($user, $role)) {
            return $errorResponse('Cannot change the role of the last Administrator.', 403);
        }

        try {
            $user->update([
                'role'   => $role,
                'divisi' => $data['divisi'] ?? $user->divisi,
            ]);

            if ($request->expectsJson()) {
                $normalized = Str::lower($role);
                $label = $this->roleOptions[$normalized] ?? Str::headline($normalized);
                return response()->json([
                    'success' => true,
                    'message' => 'User role updated successfully.',
                    'role'    => $normalized,
                    'label'   => $label,
                ]);
            }

            return back()->with('success', 'User role updated successfully.');
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'An error occurred while updating the role.',
                ], 500);
            }
            return back()->with('error', 'An error occurred while updating the role.');
        }
    }

    // =========================
    // Helpers
    // =========================

    private function mapToStoredRole(string $roleKey): string
    {
        return User::canonicalRole($roleKey) ?? self::ROLE_USER;
    }

    private function administratorCount(): int
    {
        return (int) User::query()
            ->whereIn(DB::raw('LOWER(role)'), ['admin', 'administrator'])
            ->count();
    }

    private function preventLosingLastAdministrator(User $user, string $targetRole): bool
    {
        $currentRole = Str::lower(User::canonicalRole($user->role));

        if ($currentRole !== self::ROLE_ADMIN) {
            return false;
        }

        if (Str::lower(User::canonicalRole($targetRole)) === self::ROLE_ADMIN) {
            return false;
        }

        return $this->administratorCount() <= 1;
    }

    /**
     * Cek apakah role manajerial.
     * $onlyAdmin = true → hanya cek admin; false → admin dan koor.
     */
    private function isManagerial(string $role, bool $onlyAdmin = false): bool
    {
        $r = Str::lower(User::canonicalRole($role));
        if ($onlyAdmin) {
            return $r === self::ROLE_ADMIN;
        }
        return in_array($r, [self::ROLE_ADMIN, self::ROLE_HELPDESK], true);
    }

    /**
     * Key role reguler (kategori user): semua key kecuali admin & koor.
     *
     * @return array<int, string>
     */
    private function regularRoleKeys(): array
    {
        return array_values(array_diff(
            array_keys($this->roleOptions),
            [self::ROLE_ADMIN, self::ROLE_HELPDESK]
        ));
    }

    /**
     * Admin checker.
     */
    private function isAdministrator(User $user): bool
    {
        return Str::lower(User::canonicalRole($user->role)) === self::ROLE_ADMIN;
    }

    /**
     * Root admin checker.
     */
    private function isRootAdmin(User $user): bool
    {
        return $this->isAdministrator($user) && (bool) $user->is_root_admin;
    }
}
