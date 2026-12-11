<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $local = app()->environment('local', 'testing');
        $email = config('bmp.initial_admin_email') ?? ($local ? 'admin@gits.id' : null);
        $password = config('bmp.initial_admin_password') ?? ($local ? 'ExampleOnly-ChangeMe-2026!' : null);

        if (! is_string($email) || ! filter_var(trim($email), FILTER_VALIDATE_EMAIL)
            || ! is_string($password) || strlen($password) < 12 || strlen($password) > 72
            || (! $local && $password === 'ExampleOnly-ChangeMe-2026!')) {
            throw new RuntimeException('Set BMP_INITIAL_ADMIN_EMAIL and a unique BMP_INITIAL_ADMIN_PASSWORD of 12–72 bytes.');
        }

        DB::transaction(function () use ($email, $password): void {
            $this->call(RolePermissionSeeder::class);

            $admin = User::query()->where('email_normalized', User::normalizeEmail($email))->firstOrCreate(
                [],
                ['email' => $email, 'name' => 'BMP Administrator', 'password' => $password, 'is_active' => true],
            );

            $admin->assignRole('super_admin');
        });
    }
}
