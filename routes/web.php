<?php

use App\Http\Controllers\Admin\AlatController;
use App\Http\Controllers\Admin\AlatUnitController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\LogAktivitasController;
use App\Http\Controllers\Admin\OpnameController;
use App\Http\Controllers\Admin\PeminjamanController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Peminjam\DashboardController as PeminjamDashboardController;
use App\Http\Controllers\Peminjam\KatalogController as PeminjamKatalogController;
use App\Http\Controllers\Peminjam\PeminjamanController as PeminjamPeminjamanController;
use App\Http\Controllers\Petugas\DashboardController as PetugasDashboardController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        $route = match (Auth::user()->role) {
            'admin' => 'admin.dashboard',
            'petugas' => 'petugas.dashboard',
            default => 'peminjam.dashboard',
        };

        return redirect()->route($route);
    }

    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth'])
    ->group(function () {
        Route::middleware('role:admin')->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

            Route::resource('alat', AlatController::class)->except(['show']);

            Route::resource('kategori', KategoriController::class)->except(['show']);
            Route::resource('users', UserController::class)->except(['show']);
            Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])
                ->name('users.toggle-status');

            Route::get('/logs', [LogAktivitasController::class, 'index'])->name('logs.index');

            Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
            Route::get('/laporan/print', [LaporanController::class, 'print'])->name('laporan.print');
            Route::get('/laporan/export-csv', [LaporanController::class, 'exportCsv'])->name('laporan.csv');

            Route::get('/backup', [BackupController::class, 'index'])->name('backup.index');
            Route::post('/backup', [BackupController::class, 'store'])->name('backup.store');
            Route::get('/backup/download-now', [BackupController::class, 'downloadNow'])->name('backup.download-now');
            Route::get('/backup/{filename}/download', [BackupController::class, 'download'])->name('backup.download');
            Route::post('/backup/restore', [BackupController::class, 'restore'])->name('backup.restore');
            Route::delete('/backup/{filename}', [BackupController::class, 'destroy'])->name('backup.destroy');
        });

        Route::middleware('role:admin,petugas')->group(function () {
            Route::get('/unit/print-labels', [AlatUnitController::class, 'printLabels'])->name('unit.print');
            Route::get('/unit/pdf-labels', [AlatUnitController::class, 'pdfLabels'])->name('unit.pdf');
            Route::post('/unit/scan-verify', [AlatUnitController::class, 'verifyScan'])->name('unit.scan-verify');
            Route::post('/unit/sync-stock', [AlatUnitController::class, 'syncStock'])->name('unit.sync-stock');
            Route::post('/unit/{unit}/verify', [AlatUnitController::class, 'verifyScan'])->name('unit.verify');
            Route::resource('unit', AlatUnitController::class);

            Route::get('/opname', [OpnameController::class, 'index'])->name('opname.index');
            Route::post('/opname', [OpnameController::class, 'store'])->name('opname.store');
            Route::get('/opname/{opname}', [OpnameController::class, 'show'])->name('opname.show');
            Route::post('/opname/{opname}/scan', [OpnameController::class, 'scan'])->name('opname.scan');
            Route::post('/opname/{opname}/finish', [OpnameController::class, 'finish'])->name('opname.finish');

            Route::get('/peminjaman', [PeminjamanController::class, 'index'])->name('peminjaman.index');
            Route::get('/peminjaman/{id}/nota', [PeminjamanController::class, 'nota'])->name('peminjaman.nota');
            Route::post('/peminjaman/{id}/approve', [PeminjamanController::class, 'approve'])->name('peminjaman.approve');
            Route::post('/peminjaman/{id}/reject', [PeminjamanController::class, 'reject'])->name('peminjaman.reject');
            Route::post('/peminjaman/{id}/return', [PeminjamanController::class, 'returnItem'])->name('peminjaman.return');
            Route::post('/peminjaman/{id}/attach-unit', [PeminjamanController::class, 'attachUnit'])->name('peminjaman.attach-unit');
        });
    });

Route::prefix('petugas')
    ->name('petugas.')
    ->middleware(['auth', 'role:petugas'])
    ->group(function () {
        Route::get('/dashboard', [PetugasDashboardController::class, 'index'])->name('dashboard');
    });

Route::prefix('peminjam')
    ->name('peminjam.')
    ->middleware(['auth', 'role:peminjam'])
    ->group(function () {
        Route::get('/dashboard', [PeminjamDashboardController::class, 'index'])->name('dashboard');
        Route::get('/katalog', [PeminjamKatalogController::class, 'index'])->name('katalog.index');
        Route::get('/peminjaman', [PeminjamPeminjamanController::class, 'index'])->name('peminjaman.index');
        Route::post('/peminjaman', [PeminjamPeminjamanController::class, 'store'])->name('peminjaman.store');
        Route::delete('/peminjaman/{id}', [PeminjamPeminjamanController::class, 'cancel'])->name('peminjaman.cancel');
    });
