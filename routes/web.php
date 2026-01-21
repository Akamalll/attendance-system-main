<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\Tasks\TaskManagementController;
use App\Http\Controllers\Tasks\TaskReportingController;
use App\Http\Controllers\PresenceController;
use App\Http\Controllers\SubtaskController;
use App\Http\Controllers\Reports\AttendanceReportController;
use App\Http\Controllers\Reports\TaskReportController;
use App\Http\Controllers\UserManagementController;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Root
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('register');
    }

    $user = auth()->user();
    $role = \App\Models\User::canonicalRole($user->role);

    if ($role === \App\Models\User::ROLE_ADMIN) {
        return redirect()->route('koor.pelaporan');
    }

    return redirect()->route('dashboard');
})->name('root');

/*
|--------------------------------------------------------------------------
| Guest
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    // Register
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');

    // Login
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

/*
|--------------------------------------------------------------------------
| Presence
|--------------------------------------------------------------------------
*/
Route::get('/presence', function () {
    $ictUsers = User::query()
        ->whereRaw('LOWER(role) = ?', ['ict'])
        ->orderBy('name')
        ->get(['id','name','foto']);
    return view('presence.presence', compact('ictUsers'));
})->name('presence.presence');

Route::get('/presence/embeddings', [PresenceController::class, 'embeddings'])->name('presence.embeddings');
Route::get('/presence/today',      [PresenceController::class, 'today'])->name('presence.today');
Route::get('/presence/all',        [PresenceController::class, 'all'])->name('presence.all');
Route::get('/presence/stats',      [PresenceController::class, 'stats'])->name('presence.stats');
Route::post('/presence/mark',      [PresenceController::class, 'mark'])->name('presence.mark');

/*
|--------------------------------------------------------------------------
| Auth
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('role:admin')->group(function () {
        Route::get('/presence/settings', [PresenceController::class, 'settings'])->name('presence.settings');
        Route::put('/presence/settings', [PresenceController::class, 'updateSettings'])->name('presence.settings.update');
    });

    // Profile
    Route::get('/profile',        [AuthController::class, 'showProfile'])->name('profile.show');
    Route::get('/profile/edit',   [AuthController::class, 'editProfile'])->name('profile.edit');
    Route::put('/profile/update', [AuthController::class, 'updateProfile'])->name('profile.update');
    Route::delete('/profile/photo', [AuthController::class, 'deleteProfilePhoto'])->name('profile.photo.delete');

    /*
    |----------------------------------------------------------------------
    | KOOR
    |----------------------------------------------------------------------
    */
    Route::prefix('koor')->name('koor.')->group(function () {
        // Barang
        Route::get('/barang',         [BarangController::class, 'index'])->name('barang.index');
        Route::get('/barang/create',  [BarangController::class, 'create'])->name('barang.create');
        Route::post('/barang',        [BarangController::class, 'store'])->name('barang.store');
        Route::delete('/barang/{id}', [BarangController::class, 'destroy'])->name('barang.destroy');

        // Peminjaman (halaman)
        Route::view('/peminjaman-page', 'koor.peminjaman.page')->name('peminjaman.page');

        // Peminjaman (aksi)
        Route::get('/peminjaman',                       [PeminjamanController::class, 'index'])->name('peminjaman.index');
        Route::get('/peminjaman/{id}',                  [PeminjamanController::class, 'show'])->name('peminjaman.show');
        Route::post('/peminjaman/{id}/deadline',        [PeminjamanController::class, 'setDeadline'])->name('peminjaman.setDeadline');
        Route::post('/peminjaman/{id}/approve',         [PeminjamanController::class, 'approve'])->name('peminjaman.approve');
        Route::post('/peminjaman/{id}/reject',          [PeminjamanController::class, 'reject'])->name('peminjaman.reject');
        Route::get('/peminjaman/{id}/download-pdf',     [PeminjamanController::class, 'downloadPDF'])->name('peminjaman.downloadPDF');
        Route::get('/peminjaman-telat',                 [PeminjamanController::class, 'notifikasiTelat'])->name('peminjaman.telat');
        Route::delete('/peminjaman/{id}',               [PeminjamanController::class, 'destroy'])->name('peminjaman.destroy');

        // Progress & Pelaporan
        Route::get('/progress',  [TaskReportingController::class, 'progressKoor'])->name('progress');
        Route::get('/pelaporan', [TaskReportingController::class, 'pelaporan'])->name('pelaporan');

        // Laporan & Ekspor
        Route::prefix('reports')
            ->name('reports.')
            ->middleware('role:admin,helpdesk')
            ->group(function () {
                Route::get('/', [TaskReportController::class, 'index'])->name('index');
                Route::get('/attendance', [AttendanceReportController::class, 'index'])->name('attendance');
                Route::get('/tasks/export-pdf', [TaskReportController::class, 'exportTasksPdf'])->name('tasks.export_pdf');
                Route::get('/tasks/export-excel', [TaskReportController::class, 'exportTasksExcel'])->name('tasks.export_excel');
                Route::get('/attendance/export-excel', [AttendanceReportController::class, 'exportAttendanceExcel'])->name('attendance.export_excel');
                Route::get('/attendance/export-pdf', [AttendanceReportController::class, 'exportAttendancePdf'])->name('attendance.export_pdf');
            });
    });

    /*
    |----------------------------------------------------------------------
    | General peminjaman
    |----------------------------------------------------------------------
    */
    Route::prefix('general')->name('general.')->group(function () {
        Route::get('/peminjaman/create',      [PeminjamanController::class, 'create'])->name('peminjaman.create');
        Route::post('/peminjaman',            [PeminjamanController::class, 'store'])->name('peminjaman.store');
        Route::get('/peminjaman/history',     [PeminjamanController::class, 'history'])->name('peminjaman.history');
        Route::put('/peminjaman/{id}/return', [PeminjamanController::class, 'return'])->name('peminjaman.return');
    });

    /*
    |----------------------------------------------------------------------
    | ICT
    |----------------------------------------------------------------------
    */
    Route::prefix('ict')
        ->name('ict.')
        ->middleware('role:user')
        ->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'dashboardICT'])->name('dashboard');
            Route::get('/peminjaman', [PeminjamanController::class, 'listICT'])->name('peminjaman.list');
            Route::get('/inventory',  [BarangController::class, 'inventoryICT'])->name('inventory');
            Route::get('/pelaporan',  [TaskReportingController::class, 'pelaporanIct'])->name('pelaporan');
            Route::get('/progress',   [DashboardController::class, 'progressICT'])->name('progress');
        });

    /*
    |----------------------------------------------------------------------
    | Tasks & Subtasks
    |----------------------------------------------------------------------
    */
    Route::prefix('tasks')->name('tasks.')->group(function () {
        Route::get('/create',                [TaskManagementController::class, 'create'])->name('create');
        Route::post('/',                     [TaskManagementController::class, 'store'])->name('store');
        Route::get('/export/excel',          [TaskReportingController::class, 'exportExcel'])->name('export_excel');
        Route::get('/{task}/photo',          [TaskManagementController::class, 'photo'])->name('photo');
        Route::get('/{task}',                [TaskManagementController::class, 'show'])->name('show');
        Route::get('/{task}/edit',           [TaskManagementController::class, 'edit'])->name('edit');
        Route::patch('/{task}/completion-note', [TaskManagementController::class, 'updateCompletionNote'])->name('completion_note');
        Route::put('/{task}',                [TaskManagementController::class, 'update'])->name('update');
        Route::put('/{task}/complete',       [TaskManagementController::class, 'updateCompletion'])->name('complete');
        Route::patch('/{task}/start',        [TaskManagementController::class, 'start'])->name('start');
        Route::patch('/{task}/finish',       [TaskManagementController::class, 'finish'])->name('finish');
        Route::patch('/{task}/cancel',       [TaskManagementController::class, 'cancel'])->name('cancel');
        Route::delete('/{task}',             [TaskManagementController::class, 'destroy'])->name('destroy');

        Route::patch('/{task}/toggle-completion', [TaskManagementController::class, 'toggleCompletion'])->name('toggle_completion');
        Route::patch('/{task}/update-photo',      [TaskManagementController::class, 'updatePhoto'])->name('update_photo');
        Route::delete('/{task}/photo',            [TaskManagementController::class, 'deletePhoto'])->name('photo.delete');

        Route::get('/{task}/export-pdf',              [TaskManagementController::class, 'exportPdf'])->name('export_pdf');
        Route::put('/{task}/subtasks/{subtask}/complete', [SubtaskController::class, 'updateCompletion'])->name('subtasks.complete');
    });

    Route::patch('/task-subtasks/{subtask}/toggle', [SubtaskController::class, 'toggle'])->name('task-subtasks.toggle');
    Route::delete('/task-subtasks/{subtask}',       [SubtaskController::class, 'destroy'])->name('task-subtasks.destroy');
});

/*
|--------------------------------------------------------------------------
| Superadmin
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])
    ->prefix('superadmin')
    ->name('superadmin.')
    ->group(function () {
        Route::resource('users', UserManagementController::class);
        Route::patch('users/{user}/role', [UserManagementController::class, 'changeRole'])->name('users.change-role');
        Route::post('users/{user}/promote', [UserManagementController::class, 'promote'])->name('users.promote');
        Route::post('users/{user}/demote',  [UserManagementController::class, 'demote'])->name('users.demote');
        Route::patch('users/{user}/toggle-active', [UserManagementController::class, 'toggleActive'])->name('users.toggle-active');
        Route::patch('users/{user}/password', [UserManagementController::class, 'updatePassword'])->name('users.update-password');
    });
