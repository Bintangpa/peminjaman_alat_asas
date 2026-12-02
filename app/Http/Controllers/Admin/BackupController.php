<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Services\DatabaseBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class BackupController extends Controller
{
    public function index(DatabaseBackupService $backupService): View
    {
        return view('admin.backup.index', [
            'backups' => $backupService->listBackups(),
            'dbName' => config('database.connections.mysql.database', 'db_peminjaman_alat'),
        ]);
    }

    public function store(Request $request, DatabaseBackupService $backupService): RedirectResponse
    {
        try {
            $filename = $backupService->createBackupFile();
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal membuat backup SQL: ' . $e->getMessage());
        }

        LogAktivitas::catat(
            $request->user()->id_user,
            'BACKUP DATABASE',
            "Membuat file backup SQL: {$filename}"
        );

        return back()->with('success', "Backup database berhasil disimpan sebagai {$filename}.");
    }

    public function downloadNow(Request $request, DatabaseBackupService $backupService): Response
    {
        $sql = $backupService->dumpSql();
        $dbName = (string) config('database.connections.mysql.database', 'db_peminjaman_alat');
        $filename = sprintf('%s_%s.sql', $dbName, now()->format('Y-m-d_His'));

        LogAktivitas::catat(
            $request->user()->id_user,
            'DOWNLOAD BACKUP SQL',
            "Mengunduh backup SQL langsung: {$filename}"
        );

        return response($sql, 200, [
            'Content-Type' => 'application/sql; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function download(string $filename, DatabaseBackupService $backupService): BinaryFileResponse
    {
        $path = $backupService->resolveBackupPath($filename);
        if (! File::exists($path)) {
            abort(404, 'File backup tidak ditemukan.');
        }

        return response()->download($path, basename($path), [
            'Content-Type' => 'application/sql; charset=UTF-8',
        ]);
    }

    public function restore(Request $request, DatabaseBackupService $backupService): RedirectResponse
    {
        $request->validate([
            'sql_file' => ['required', 'file', 'max:20480'],
            'confirm_restore' => ['accepted'],
        ], [
            'sql_file.required' => 'Pilih file .sql yang akan di-restore.',
            'confirm_restore.accepted' => 'Centang konfirmasi sebelum melakukan restore database.',
        ]);

        $file = $request->file('sql_file');
        if (strtolower($file->getClientOriginalExtension()) !== 'sql') {
            return back()->with('error', 'File harus berekstensi .sql.');
        }

        try {
            $backupService->restoreFromFile($file->getRealPath());
        } catch (Throwable $e) {
            return back()->with('error', 'Restore gagal: ' . $e->getMessage());
        }

        LogAktivitas::catat(
            $request->user()->id_user,
            'RESTORE DATABASE',
            'Melakukan restore database dari file: ' . $file->getClientOriginalName()
        );

        return back()->with('success', 'Database berhasil di-restore dari file ' . $file->getClientOriginalName() . '.');
    }

    public function destroy(Request $request, string $filename, DatabaseBackupService $backupService): RedirectResponse
    {
        $path = $backupService->resolveBackupPath($filename);
        if (! File::exists($path)) {
            return back()->with('error', 'File backup tidak ditemukan.');
        }

        File::delete($path);

        LogAktivitas::catat(
            $request->user()->id_user,
            'HAPUS BACKUP SQL',
            "Menghapus file backup: {$filename}"
        );

        return back()->with('success', "File backup {$filename} berhasil dihapus.");
    }
}
