<?php

namespace App\Console\Commands;

use App\Support\SupabaseImporter;
use Illuminate\Console\Command;

/**
 * php artisan supabase:import-json storage/app/import/supabase-export.json
 *
 * Reads one JSON file shaped like {"projects": [ {...}, ... ], "services": [...], ...}
 * and adds the rows to MySQL. Rows that already exist are updated.
 * Tables that are not in the file, or are null, are skipped.
 */
class ImportSupabaseJson extends Command
{
    protected $signature = 'supabase:import-json {file=storage/app/import/supabase-export.json} {--dry-run : Only show what would be imported}';

    protected $description = 'Import a Supabase JSON export into the MySQL tables';

    public function handle(): int
    {
        $file = $this->argument('file');
        if (! str_starts_with($file, '/') && ! preg_match('/^[A-Za-z]:[\\\\\/]/', $file)) {
            $file = base_path($file);
        }
        if (! is_file($file)) {
            $this->error("File not found: $file");

            return self::FAILURE;
        }

        $data = json_decode(file_get_contents($file), true);
        if (! is_array($data)) {
            $this->error('The file is not valid JSON: '.json_last_error_msg());

            return self::FAILURE;
        }

        foreach (array_diff(array_keys($data), SupabaseImporter::ORDER) as $table) {
            $this->warn("- $table: not imported (".($table === 'admin_users'
                ? 'create the admin with php artisan admin:create'
                : 'no such table here').')');
        }

        $failed = false;
        foreach (SupabaseImporter::ORDER as $table) {
            $rows = $data[$table] ?? null;
            if (! is_array($rows) || $rows === []) {
                $this->line("- $table: nothing to import");
                continue;
            }
            try {
                $result = SupabaseImporter::import($table, $rows, (bool) $this->option('dry-run'));
            } catch (\Throwable $e) {
                $this->error("- $table: stopped, nothing saved for this table. ".$e->getMessage());
                $failed = true;
                continue;
            }
            $this->info("- $table: {$result['count']} rows");
            if ($result['skipped']) {
                $this->warn('  skipped columns: '.implode(', ', $result['skipped']));
            }
        }

        $this->info($this->option('dry-run') ? 'Dry run finished, nothing was saved.' : 'Import finished.');

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
