<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;

class DatabaseBackupService
{
    public function backupDirectory(): string
    {
        $dir = storage_path('app/backups');
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        return $dir;
    }

    /**
     * @return list<array{name:string,size:int,modified_at:int}>
     */
    public function listBackups(): array
    {
        $dir = $this->backupDirectory();
        $files = File::files($dir);
        $list = [];

        foreach ($files as $file) {
            if (strtolower($file->getExtension()) !== 'sql') {
                continue;
            }
            $list[] = [
                'name' => $file->getFilename(),
                'size' => $file->getSize(),
                'modified_at' => $file->getMTime(),
            ];
        }

        usort($list, fn (array $a, array $b) => $b['modified_at'] <=> $a['modified_at']);

        return $list;
    }

    public function createBackupFile(): string
    {
        $dbName = (string) config('database.connections.mysql.database', 'db_peminjaman_alat');
        $filename = sprintf('backup_%s_%s.sql', $dbName, now()->format('Y-m-d_His'));
        $fullPath = $this->backupDirectory() . DIRECTORY_SEPARATOR . $filename;

        $sql = $this->dumpSql();
        File::put($fullPath, $sql);

        return $filename;
    }

    public function dumpSql(): string
    {
        $cfg = config('database.connections.mysql');
        $mysqldump = $this->findBinary('mysqldump');

        if ($mysqldump !== null) {
            $args = [
                $mysqldump,
                '--host=' . ($cfg['host'] ?? '127.0.0.1'),
                '--port=' . (string) ($cfg['port'] ?? 3306),
                '--user=' . ($cfg['username'] ?? 'root'),
                '--routines',
                '--triggers',
                '--events',
                '--add-drop-table',
                '--single-transaction',
                '--default-character-set=utf8mb4',
                (string) $cfg['database'],
            ];

            $password = (string) ($cfg['password'] ?? '');
            if ($password !== '') {
                $args[] = '--password=' . $password;
            }

            $process = new Process($args);
            $process->setTimeout(60);
            $process->run();

            if ($process->isSuccessful() && trim($process->getOutput()) !== '') {
                return $process->getOutput();
            }
        }

        return $this->dumpViaPdo((string) $cfg['database']);
    }

    public function restoreFromFile(string $sqlFilePath): void
    {
        if (! File::exists($sqlFilePath)) {
            throw new RuntimeException('File SQL tidak ditemukan.');
        }

        $cfg = config('database.connections.mysql');
        $mysql = $this->findBinary('mysql');

        if ($mysql !== null) {
            $args = [
                $mysql,
                '--host=' . ($cfg['host'] ?? '127.0.0.1'),
                '--port=' . (string) ($cfg['port'] ?? 3306),
                '--user=' . ($cfg['username'] ?? 'root'),
                '--default-character-set=utf8mb4',
                (string) $cfg['database'],
            ];

            $password = (string) ($cfg['password'] ?? '');
            if ($password !== '') {
                $args[] = '--password=' . $password;
            }

            $process = new Process($args);
            $process->setTimeout(120);
            $process->setInput(File::get($sqlFilePath));
            $process->run();

            if (! $process->isSuccessful()) {
                throw new RuntimeException('Gagal restore via mysql: ' . trim($process->getErrorOutput() ?: $process->getOutput()));
            }

            return;
        }

        throw new RuntimeException('Binary mysql CLI tidak ditemukan untuk memproses restore SQL.');
    }

    public function resolveBackupPath(string $filename): string
    {
        if (! preg_match('/^[A-Za-z0-9._-]+\.sql$/', $filename)) {
            throw new RuntimeException('Nama file backup tidak valid.');
        }

        return $this->backupDirectory() . DIRECTORY_SEPARATOR . basename($filename);
    }

    private function findBinary(string $name): ?string
    {
        $candidates = PHP_OS_FAMILY === 'Windows'
            ? ["C:\\xampp\\mysql\\bin\\{$name}.exe", "C:\\laragon\\bin\\mysql\\mysql-8.0.30-winx64\\bin\\{$name}.exe"]
            : ["/usr/bin/{$name}", "/usr/local/bin/{$name}"];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        $which = PHP_OS_FAMILY === 'Windows' ? ['where', $name] : ['which', $name];
        $proc = new Process($which);
        $proc->run();
        if ($proc->isSuccessful()) {
            $firstLine = trim(explode("\n", str_replace("\r", '', $proc->getOutput()))[0] ?? '');
            if ($firstLine !== '' && is_file($firstLine)) {
                return $firstLine;
            }
        }

        return null;
    }

    private function dumpViaPdo(string $dbName): string
    {
        $pdo = DB::connection('mysql')->getPdo();
        $out = "-- Backup SQL generated via PHP PDO\n";
        $out .= "-- Database: `{$dbName}`\n";
        $out .= "-- Generated: " . now()->toDateTimeString() . "\n\n";
        $out .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        $tables = DB::select('SHOW FULL TABLES');
        $key = 'Tables_in_' . $dbName;

        $views = [];
        foreach ($tables as $row) {
            $arr = (array) $row;
            $name = $arr[$key] ?? reset($arr);
            $type = $arr['Table_type'] ?? 'BASE TABLE';
            if ($type === 'VIEW') {
                $views[] = $name;
                continue;
            }

            $createRow = (array) DB::selectOne("SHOW CREATE TABLE `{$name}`");
            $createSql = $createRow['Create Table'] ?? '';
            $out .= "DROP TABLE IF EXISTS `{$name}`;\n{$createSql};\n\n";

            $rows = DB::table($name)->get();
            if ($rows->isNotEmpty()) {
                foreach ($rows as $r) {
                    $cols = [];
                    $vals = [];
                    foreach ((array) $r as $col => $val) {
                        $cols[] = "`{$col}`";
                        $vals[] = $val === null ? 'NULL' : $pdo->quote((string) $val);
                    }
                    $out .= "INSERT INTO `{$name}` (" . implode(', ', $cols) . ') VALUES (' . implode(', ', $vals) . ");\n";
                }
                $out .= "\n";
            }
        }

        foreach ($views as $viewName) {
            $createView = (array) DB::selectOne("SHOW CREATE VIEW `{$viewName}`");
            $viewSql = $createView['Create View'] ?? '';
            if ($viewSql !== '') {
                $out .= "DROP VIEW IF EXISTS `{$viewName}`;\n{$viewSql};\n\n";
            }
        }

        $out .= "SET FOREIGN_KEY_CHECKS=1;\n";

        return $out;
    }
}
