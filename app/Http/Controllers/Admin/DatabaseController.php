<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseController extends Controller
{
    public function import(Request $request)
    {
        $request->validate([
            'database_file' => ['required', 'file', 'max:102400'],
        ]);

        $file = $request->file('database_file');
        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension === 'zip' && class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            if ($zip->open($file->getRealPath()) !== true) {
                return back()->withErrors(['database_file' => 'Invalid backup archive.']);
            }
            $zip->extractTo(public_path());

            $databaseFile = $zip->getNameIndex(0);
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (str_starts_with($name, 'database/') && str_ends_with($name, '.sqlite')) {
                    $databaseFile = public_path($name);
                    break;
                }
            }
            $zip->close();

            $uploadedDatabase = public_path($databaseFile);
            if (is_file($uploadedDatabase) && str_contains($uploadedDatabase, 'database/')) {
                $liveDatabase = DB::connection()->getDatabaseName();
                DB::disconnect();
                copy($uploadedDatabase, $liveDatabase);
                DB::purge();
                DB::reconnect();
            }

            return back()->with('success', 'Full backup imported successfully.');
        }

        if ($extension === 'sqlite' || $extension === 'db') {
            $databaseFile = DB::connection()->getDatabaseName();
            DB::disconnect();
            copy($file->getRealPath(), $databaseFile);
            DB::purge();
            DB::reconnect();

            return back()->with('success', 'Database restored successfully.');
        }

        if ($extension !== 'sql') {
            return back()->withErrors(['database_file' => 'Please upload a .sql or .sqlite database file.']);
        }

        try {
            DB::unprepared(file_get_contents($file->getRealPath()));
        } catch (\Throwable $exception) {
            return back()->withErrors(['database_file' => 'Database import failed: ' . $exception->getMessage()]);
        }

        return back()->with('success', 'Database imported successfully.');
    }
    public function export(Request $request)
    {
        $format = in_array($request->query('format'), ['sqlite', 'zip'], true)
            ? $request->query('format')
            : 'sql';
        $stamp = now()->format('Ymd-His');

        $databaseFile = DB::connection()->getDatabaseName();

        if ($format === 'sqlite') {
            return response()->download($databaseFile, 'rcb-database-' . $stamp . '.sqlite');
        }

        if ($format === 'zip' && class_exists(\ZipArchive::class)) {
            $zipPath = storage_path('app/rcb-backup-' . $stamp . '.zip');
            $zip = new \ZipArchive();
            if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
                $zip->addFile($databaseFile, 'database/rcb-database.sqlite');

                $uploads = public_path('uploads');
                if (is_dir($uploads)) {
                    $iterator = new \RecursiveIteratorIterator(
                        new \RecursiveDirectoryIterator($uploads, \FilesystemIterator::SKIP_DOTS),
                        \RecursiveIteratorIterator::LEAVES_ONLY
                    );
                    foreach ($iterator as $file) {
                        if ($file->isFile()) {
                            $relative = 'uploads/' . str_replace('\\', '/', substr($file->getPathname(), strlen($uploads) + 1));
                            $zip->addFile($file->getPathname(), $relative);
                        }
                    }
                }
                $zip->close();

                return response()->download($zipPath, 'rcb-full-backup-' . $stamp . '.zip')->deleteFileAfterSend(true);
            }
        }

        return response()->streamDownload(function () use ($stamp) {
            echo "-- RCB database export\n";
            echo "-- Generated: " . now()->toDateTimeString() . "\n";
            echo "SET NAMES utf8mb4;\n";
            echo "SET FOREIGN_KEY_CHECKS=0;\n";

            $tables = collect(DB::select(
                "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"
            ))->pluck('name');

            foreach ($tables as $table) {
                echo "\n-- ----------------------------\n";
                echo "-- Table: {$table}\n";
                echo "-- ----------------------------\n";
                echo "DELETE FROM `{$table}`;\n";

                $columns = Schema::getColumnListing($table);
                $quoted = implode(', ', array_map(fn ($c) => '`' . $c . '`', $columns));

                foreach (DB::table($table)->get() as $row) {
                    $row = (array) $row;
                    $values = implode(', ', array_map(fn ($v) => $this->quoteValue($v), array_values($row)));
                    echo "INSERT INTO `{$table}` ({$quoted}) VALUES ({$values});\n";
                }
            }

            echo "\nSET FOREIGN_KEY_CHECKS=1;\n";
        }, 'rcb-database-' . $stamp . '.sql', [
            'Content-Type' => 'application/sql',
        ]);
    }

    private function quoteValue($value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        $escaped = str_replace(
            ["\\", "\n", "\r", "\x00", "\x1a"],
            ["\\\\", "\\n", "\\r", "\\0", "\\Z"],
            (string) $value
        );

        return "'" . str_replace("'", "''", $escaped) . "'";
    }
}
