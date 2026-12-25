<?php

namespace App\Console\Commands;

use App\Support\SupabaseImporter;
use Illuminate\Console\Command;

/**
 * php artisan supabase:import-csv storage/app/import
 *
 * Reads one CSV per table (exported from the Supabase Table Editor, e.g. projects.csv)
 * and adds the rows to MySQL. Rows that already exist (same id) are updated.
 * Columns that are not in config/tables.php are skipped and listed.
 */
class ImportSupabaseCsv extends Command
{
    protected $signature = 'supabase:import-csv {dir=storage/app/import} {--dry-run : Only show what would be imported}';

    protected $description = 'Import Supabase CSV exports into the MySQL tables';

    public function handle(): int
    {
        $dir = rtrim($this->argument('dir'), '/');
        if (! str_starts_with($dir, '/')) {
            $dir = base_path($dir);
        }
        if (! is_dir($dir)) {
            $this->error("Folder not found: $dir");

            return self::FAILURE;
        }

        foreach (SupabaseImporter::ORDER as $table) {
            $file = "$dir/$table.csv";
            if (! is_file($file)) {
                $this->line("- $table: no $table.csv, skipped");
                continue;
            }
            $this->importFile($table, $file);
        }

        $this->info($this->option('dry-run') ? 'Dry run finished, nothing was saved.' : 'Import finished.');

        return self::SUCCESS;
    }

    private function importFile(string $table, string $file): void
    {
        $handle = fopen($file, 'r');
        $header = fgetcsv($handle, escape: '\\');
        if (! $header) {
            $this->warn("- $table: empty file");
            fclose($handle);

            return;
        }
        $header = array_map(fn ($h) => trim(preg_replace('/^\xEF\xBB\xBF/', '', $h)), $header);

        $rows = [];
        while (($line = fgetcsv($handle, escape: '\\')) !== false) {
            if ($line === [null]) {
                continue;
            }
            $row = [];
            foreach ($header as $i => $column) {
                $value = $line[$i] ?? null;
                $row[$column] = ($value === '' || $value === 'NULL') ? null : $value;
            }
            $rows[] = $row;
        }
        fclose($handle);

        try {
            $result = SupabaseImporter::import($table, $rows, (bool) $this->option('dry-run'));
        } catch (\Throwable $e) {
            $this->error("- $table: stopped, nothing saved for this table. ".$e->getMessage());

            return;
        }

        $this->info("- $table: {$result['count']} rows");
        if ($result['skipped']) {
            $this->warn('  skipped columns: '.implode(', ', $result['skipped']));
        }
    }
}
