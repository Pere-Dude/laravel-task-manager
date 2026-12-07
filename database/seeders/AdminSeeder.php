<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $name = config('admin.name');
        $email = config('admin.email');
        $password = config('admin.password');

        if (! $name || ! $email || ! $password) {
            $this->command->warn('ADMIN_NAME, ADMIN_EMAIL, ADMIN_PASSWORD не заданы — AdminSeeder пропущен.');

            return;
        }

        if (strlen($password) < 8) {
            throw new RuntimeException('ADMIN_PASSWORD должен быть минимум 8 символов.');
        }

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
                'is_active' => true,
                'locale' => config('admin.locale', 'en'),
            ]
        );

        // email_verified_at не в fillable - устанавливаем через forceFill
        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        $user->syncRoles(['admin']);

        $this->command->info("Admin: {$email}");
    }
}
