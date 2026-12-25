<?php

namespace App\Console\Commands;

use App\Support\TableSchema;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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

    // Parents before children, because images and videos point to an initiative.
    private const ORDER = [
        'site_settings', 'services', 'projects', 'initiatives', 'initiative_images',
        'initiative_videos', 'gallery_images', 'partners', 'impact_stats',
        'contact_messages', 'newsletter_subscribers',
    ];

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

        foreach (self::ORDER as $table) {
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

            return;
        }
        $header = array_map(fn ($h) => trim(preg_replace('/^\xEF\xBB\xBF/', '', $h)), $header);

        $columns = TableSchema::columns($table);
        $unknown = array_diff($header, array_keys($columns));
        $count = 0;

        DB::beginTransaction();
        try {
            while (($line = fgetcsv($handle, escape: '\\')) !== false) {
                if ($line === [null]) {
                    continue;
                }
                $row = [];
                foreach ($header as $i => $column) {
                    if (! isset($columns[$column])) {
                        continue;
                    }
                    $value = $line[$i] ?? null;
                    $value = ($value === '' || $value === 'NULL') ? null : $value;
                    $row[$column] = TableSchema::toDb($columns[$column], $value);
                }
                $row['id'] = $row['id'] ?? (string) Str::uuid();

                if (! $this->option('dry-run')) {
                    DB::table($table)->updateOrInsert(['id' => $row['id']], $row);
                }
                $count++;
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error("- $table: stopped, nothing saved for this table. ".$e->getMessage());
            fclose($handle);

            return;
        }
        fclose($handle);

        $this->info("- $table: $count rows");
        if ($unknown) {
            $this->warn('  skipped columns: '.implode(', ', $unknown));
        }
    }
}
