<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Saves rows exported from Supabase into a MySQL table.
 * A row that already exists is updated, so running the import twice is safe:
 * site_settings rows match by their key, every other table by its id.
 */
class SupabaseImporter
{
    // Parents before children, because images and videos point to an initiative.
    public const ORDER = [
        'site_settings', 'services', 'projects', 'initiatives', 'initiative_images',
        'initiative_videos', 'gallery_images', 'partners', 'impact_stats',
        'contact_messages', 'newsletter_subscribers',
    ];

    /**
     * @param  iterable<array<string, mixed>>  $rows
     * @return array{count: int, skipped: array<int, string>}
     */
    public static function import(string $table, iterable $rows, bool $dryRun): array
    {
        $columns = TableSchema::columns($table);
        $skipped = [];
        $count = 0;

        DB::transaction(function () use ($table, $rows, $dryRun, $columns, &$skipped, &$count) {
            foreach ($rows as $source) {
                $row = [];
                foreach ($source as $column => $value) {
                    if (! isset($columns[$column])) {
                        $skipped[$column] = true;
                        continue;
                    }
                    $row[$column] = TableSchema::toDb($columns[$column], $value);
                }

                if ($table === 'site_settings') {
                    if (! isset($row['key'])) {
                        continue;
                    }
                    $match = ['key' => $row['key']];
                    $existing = DB::table($table)->where('key', $row['key'])->value('id');
                    $row['id'] = $row['id'] ?? $existing ?? (string) Str::uuid();
                } else {
                    $row['id'] = $row['id'] ?? (string) Str::uuid();
                    $match = ['id' => $row['id']];
                }

                if (! $dryRun) {
                    DB::table($table)->updateOrInsert($match, $row);
                }
                $count++;
            }
        });

        return ['count' => $count, 'skipped' => array_keys($skipped)];
    }
}
