<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateSuperAdmin extends Command
{
    protected $signature = 'merso:create-super-admin {email? : Alamat email super admin}';

    protected $description = 'Buat akun super admin pertama secara interaktif (password tidak ditampilkan dan di-hash)';

    public function handle(): int
    {
        $email = trim((string) ($this->argument('email') ?: $this->ask('Alamat email super admin')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Format email tidak valid. Super admin tidak dibuat.');

            return self::FAILURE;
        }

        $existing = User::where('email', $email)->first();

        if ($existing && $existing->isSuperAdmin()) {
            $this->info("Akun {$email} sudah merupakan super admin.");

            return self::SUCCESS;
        }

        if ($existing) {
            $promote = $this->confirm("Pengguna dengan email {$email} sudah ada sebagai {$existing->role_label}. Jadikan super admin?", false);

            if (! $promote) {
                $this->warn('Dibatalkan. Role pengguna tidak diubah.');

                return self::SUCCESS;
            }
        }

        $name = $existing?->name ?: $this->ask('Nama super admin', str(strstr($email, '@', true))->headline()->value());

        $password = $this->secret('Password super admin');
        $confirmation = $this->secret('Konfirmasi password super admin');

        if ($password !== $confirmation) {
            $this->error('Konfirmasi password tidak cocok. Super admin tidak dibuat.');

            return self::FAILURE;
        }

        if (strlen((string) $password) < 8) {
            $this->error('Password minimal 8 karakter. Super admin tidak dibuat.');

            return self::FAILURE;
        }

        if ($existing) {
            $existing->forceFill([
                'name' => $name,
                'password' => Hash::make($password),
                'role' => User::ROLE_SUPER_ADMIN,
            ])->save();

            $this->info("Pengguna {$email} berhasil dijadikan super admin.");

            return self::SUCCESS;
        }

        User::forceCreate([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $this->info("Super admin {$email} berhasil dibuat. Silakan masuk melalui /admin/login.");

        return self::SUCCESS;
    }
}
