<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateOwner extends Command
{
    protected $signature = 'koskita:owner';

    protected $description = 'Buat atau perbarui akun Pemilik KosKita';

    public function handle(): int
    {
        $name = $this->ask('Nama pemilik');
        $email = strtolower((string) $this->ask('Email pemilik'));
        $password = $this->secret('Kata sandi (minimal 12 karakter)');

        if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen((string) $password) < 12) {
            $this->error('Nama, email valid, dan kata sandi minimal 12 karakter wajib diisi.');
            return self::FAILURE;
        }

        User::updateOrCreate(['email' => $email], [
            'name' => $name,
            'password' => Hash::make($password),
        ]);

        $this->info('Akun Pemilik siap digunakan.');

        return self::SUCCESS;
    }
}
