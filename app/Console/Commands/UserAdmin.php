<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Audit;
use Illuminate\Console\Command;

/** The first administrator of a new install. */
class UserAdmin extends Command
{
    protected $signature = 'user:admin {email} {name : Full name, in quotes}';

    protected $description = 'Add an administrator, or make an existing user one';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('That is not an email address.');

            return self::FAILURE;
        }
        $user = User::firstOrNew(['email' => $email]);
        $user->fill(['name' => $this->argument('name'), 'role' => 'admin', 'is_active' => true])->save();
        Audit::log('user.made_admin', $user);
        $this->info($user->name.' is an administrator. Local password: php artisan user:password '.$email);

        return self::SUCCESS;
    }
}
