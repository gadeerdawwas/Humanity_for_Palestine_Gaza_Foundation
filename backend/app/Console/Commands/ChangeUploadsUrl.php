<?php

namespace App\Console\Commands;

use App\Support\TableSchema;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * php artisan uploads:change-url http://localhost:8000 https://api.example.org
 *
 * Image links are saved with the API address in front (APP_URL/uploads/...).
 * After moving the database from your computer to the server, this changes
 * that address in every saved link.
 */
class ChangeUploadsUrl extends Command
{
    protected $signature = 'uploads:change-url {from : The old address, e.g. http://localhost:8000} {to : The new address, e.g. https://api.example.org} {--dry-run : Only count the links}';

    protected $description = 'Change the address in front of saved image links';

    public function handle(): int
    {
        $from = rtrim($this->argument('from'), '/').'/uploads/';
        $to = rtrim($this->argument('to'), '/').'/uploads/';
        $total = 0;

        foreach (array_keys(config('tables')) as $table) {
            $textColumns = array_keys(array_filter(
                TableSchema::columns($table),
                fn ($type) => in_array($type, ['string', 'text'], true)
            ));

            foreach (DB::table($table)->get() as $row) {
                $changes = [];
                foreach ($textColumns as $column) {
                    $value = $row->$column ?? null;
                    if (is_string($value) && str_contains($value, $from)) {
                        $changes[$column] = str_replace($from, $to, $value);
                    }
                }
                if ($changes) {
                    $total += count($changes);
                    if (! $this->option('dry-run')) {
                        DB::table($table)->where('id', $row->id)->update($changes);
                    }
                }
            }
        }

        $this->info(($this->option('dry-run') ? 'Would change ' : 'Changed ')."$total links.");

        return self::SUCCESS;
    }
}
