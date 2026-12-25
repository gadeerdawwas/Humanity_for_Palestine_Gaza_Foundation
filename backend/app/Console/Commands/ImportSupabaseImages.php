<?php

namespace App\Console\Commands;

use App\Support\TableSchema;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * php artisan supabase:import-images
 *
 * Finds image links that still point to Supabase Storage
 * (.../storage/v1/object/public/{bucket}/{path}), downloads each file to
 * public/uploads/{bucket}/{path}, and changes the link to the new address.
 * Run it after supabase:import-csv, and before the Supabase project is deleted.
 */
class ImportSupabaseImages extends Command
{
    protected $signature = 'supabase:import-images {--dry-run : Only list the files}';

    protected $description = 'Copy images from Supabase Storage to this server and update the links';

    private const PATTERN = '#https://[A-Za-z0-9.\-]+/storage/v1/object/public/([A-Za-z0-9_\-]+)/([^\s"\'?]+)#';

    public function handle(): int
    {
        $disk = Storage::disk('uploads');
        $done = [];
        $failed = 0;

        foreach (array_keys(config('tables')) as $table) {
            $textColumns = array_keys(array_filter(
                TableSchema::columns($table),
                fn ($type) => in_array($type, ['string', 'text'], true)
            ));

            foreach (DB::table($table)->get() as $row) {
                $changes = [];

                foreach ($textColumns as $column) {
                    $value = $row->$column ?? null;
                    if (! is_string($value) || ! str_contains($value, '/storage/v1/object/public/')) {
                        continue;
                    }

                    $new = preg_replace_callback(self::PATTERN, function ($m) use ($disk, &$done, &$failed) {
                        [$url, $bucket, $path] = $m;
                        $path = rawurldecode($path);
                        $target = "$bucket/$path";

                        if (str_contains($path, '..')) {
                            $failed++;

                            return $url;
                        }
                        if (isset($done[$url])) {
                            return $done[$url];
                        }
                        if ($this->option('dry-run')) {
                            $this->line("would copy: $target");

                            return $url;
                        }

                        try {
                            $response = Http::timeout(60)->retry(2, 1000, throw: false)->get($url);
                        } catch (\Throwable $e) {
                            $this->warn("could not download: $url (".$e->getMessage().')');
                            $failed++;

                            return $url;
                        }
                        if (! $response->successful()) {
                            $this->warn("could not download: $url");
                            $failed++;

                            return $url;
                        }
                        $disk->put($target, $response->body());

                        return $done[$url] = $disk->url(implode('/', array_map('rawurlencode', explode('/', $target))));
                    }, $value);

                    if ($new !== $value) {
                        $changes[$column] = $new;
                    }
                }

                if ($changes && ! $this->option('dry-run')) {
                    DB::table($table)->where('id', $row->id)->update($changes);
                }
            }
        }

        $this->info('Copied '.count($done)." files. Failed: $failed.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
