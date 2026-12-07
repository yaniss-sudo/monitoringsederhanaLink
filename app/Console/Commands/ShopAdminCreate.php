<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class ShopAdminCreate extends Command
{
    protected $signature = 'shop:admin-create {email : Email untuk login admin} {--name= : Nama tampilan}';

    protected $description = 'Buat akun admin web pelanggan.';

    public function handle(): int
    {
        $email = (string) $this->argument('email');

        if (User::where('email', $email)->exists()) {
            $this->error("Email {$email} sudah terdaftar.");
            return self::FAILURE;
        }

        $password = (string) $this->secret('Kata sandi (minimal 8 karakter)');
        if (strlen($password) < 8) {
            $this->error('Kata sandi minimal 8 karakter.');
            return self::FAILURE;
        }
        if ($password !== (string) $this->secret('Ulangi kata sandi')) {
            $this->error('Kata sandi tidak sama.');
            return self::FAILURE;
        }

        User::create([
            'name'     => $this->option('name') ?: $email,
            'email'    => $email,
            'password' => Hash::make($password),
        ]);

        $this->info("Admin {$email} dibuat.");
        return self::SUCCESS;
    }
}
