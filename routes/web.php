<?php

use App\Http\Controllers\AchievementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PeriodeController;
use App\Http\Controllers\SpkController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect(Auth::check() ? Auth::user()->homeUrl() : '/login'));

// Login & logout. Tidak ada pendaftaran umum: semua akun dibuat oleh admin.
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Catatan revisi: tidak ada rute DELETE. Data hanya bisa ditambah dan diedit.
Route::middleware('auth')->prefix('spk')->group(function () {

    // SEMUA ROLE: mengganti kata sandi sendiri
    Route::middleware('role:admin,pemilik,guru,murid')->group(function () {
        Route::get('password', [AuthController::class, 'editPassword'])->name('password.edit');
        Route::put('password', [AuthController::class, 'updatePassword'])->middleware('throttle:10,1')->name('password.update');
    });

    // 1. GURU, ADMIN & PEMILIK: melihat data
    Route::middleware('role:guru,admin,pemilik')->group(function () {
        Route::get('dashboard', [SpkController::class, 'dashboard'])->name('dashboard');
        Route::get('criteria', [SpkController::class, 'indexCriteria'])->name('criteria.index');
        Route::get('students', [SpkController::class, 'indexStudents'])->name('students.index');
        Route::get('evaluations', [SpkController::class, 'indexEvaluations'])->name('evaluations.index');
        Route::get('calculate', [SpkController::class, 'calculateSpk'])->name('spk.calculate');
        Route::get('report', [SpkController::class, 'report'])->name('report.index');
    });

    // KHUSUS GURU: input nilai C3
    Route::middleware('role:guru')->group(function () {
        Route::get('evaluations/c3', [SpkController::class, 'createC3Evaluation'])->name('evaluations.c3.create');
        Route::post('evaluations/c3', [SpkController::class, 'storeC3Evaluation'])->name('evaluations.c3.store');
    });

    // 2. ADMIN & PEMILIK: tambah dan edit
    Route::middleware('role:admin,pemilik')->group(function () {
        Route::post('students', [SpkController::class, 'storeStudent'])->name('students.store');
        Route::put('students/{id}', [SpkController::class, 'updateStudent'])->name('students.update');

        Route::put('criteria/{id}', [SpkController::class, 'updateCriterion'])->name('criteria.update');

        Route::get('evaluations/create', [SpkController::class, 'createEvaluation'])->name('evaluations.create');
        Route::post('evaluations', [SpkController::class, 'storeEvaluation'])->name('evaluations.store');
        Route::get('evaluations/{studentId}/edit', [SpkController::class, 'editEvaluation'])->name('evaluations.edit');
        Route::put('evaluations/{studentId}', [SpkController::class, 'updateEvaluation'])->name('evaluations.update');

        Route::get('periods', [PeriodeController::class, 'index'])->name('periods.index');
        Route::post('periods', [PeriodeController::class, 'store'])->name('periods.store');
        Route::put('periods/{periode}', [PeriodeController::class, 'update'])->whereNumber('periode')->name('periods.update');
        Route::post('periods/{periode}/reopen', [PeriodeController::class, 'ajukanBuka'])->whereNumber('periode')->name('periods.reopen');
        Route::put('period-requests/{pengajuan}/cancel', [PeriodeController::class, 'batalkan'])->whereNumber('pengajuan')->name('period-requests.cancel');

        Route::get('users', [SpkController::class, 'indexUsers'])->name('users.index');
        Route::post('users', [SpkController::class, 'storeUser'])->name('users.store');
        Route::put('users/{id}', [SpkController::class, 'updateUser'])->name('users.update');

        Route::get('achievements', [AchievementController::class, 'index'])->name('achievements.index');
        Route::get('achievements/{prestasi}', [AchievementController::class, 'show'])->whereNumber('prestasi')->name('achievements.show');
    });

    // KHUSUS PEMILIK: menyetujui/menolak pengajuan membuka kembali periode
    Route::middleware('role:pemilik')->group(function () {
        Route::put('period-requests/{pengajuan}', [PeriodeController::class, 'putuskan'])->whereNumber('pengajuan')->name('period-requests.decide');
    });

    // 3. ADMIN: memeriksa bukti prestasi (C5)
    Route::middleware('role:admin')->group(function () {
        Route::put('achievements/{prestasi}/verify', [AchievementController::class, 'verify'])->name('achievements.verify');
    });

    // 4. MURID: nilai pribadi dan bukti prestasi
    Route::middleware('role:murid')->group(function () {
        Route::get('my-grades', [SpkController::class, 'myGrades'])->name('student.grades');
        Route::get('notifications', [SpkController::class, 'notifications'])->name('student.notifications');
        Route::get('my-achievements', [AchievementController::class, 'mine'])->name('achievements.mine');
        Route::get('my-achievements/create', [AchievementController::class, 'create'])->name('achievements.create');
        Route::post('my-achievements', [AchievementController::class, 'store'])->name('achievements.store');
        Route::get('my-achievements/{prestasi}/edit', [AchievementController::class, 'edit'])->name('achievements.edit');
        Route::put('my-achievements/{prestasi}', [AchievementController::class, 'update'])->name('achievements.update');
    });

    // Berkas bukti: admin, pemilik, dan murid pemilik bukti (dicek lagi di controller)
    Route::get('achievements/{prestasi}/file', [AchievementController::class, 'file'])
        ->middleware('role:admin,pemilik,murid')->name('achievements.file');
});
