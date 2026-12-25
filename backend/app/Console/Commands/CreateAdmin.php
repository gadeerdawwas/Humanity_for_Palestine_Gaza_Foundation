<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * php artisan admin:create someone@example.org
 * Makes (or updates) a user and lets them log in to /admin. The password is typed, not shown.
 */
class CreateAdmin extends Command
{
    protected $signature = 'admin:create {email} {--name=Admin}';

    protected $description = 'Create or update an admin who can log in to the dashboard';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('That email address is not valid.');

            return self::FAILURE;
        }

        $password = $this->secret('Password (at least 10 characters)');
        if (strlen((string) $password) < 10) {
            $this->error('The password must be at least 10 characters.');

            return self::FAILURE;
        }
        if ($password !== $this->secret('Type the password again')) {
            $this->error('The two passwords do not match.');

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->name = $user->name ?: $this->option('name');
        $user->password = $password;
        $user->save();

        DB::table('admin_users')->updateOrInsert(
            ['user_id' => $user->id],
            ['id' => (string) Str::uuid()]
        );

        $this->info("Admin ready: $email");

        return self::SUCCESS;
    }
}
