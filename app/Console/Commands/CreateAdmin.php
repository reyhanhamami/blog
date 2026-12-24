<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\AdminAccount;
use Illuminate\Console\Command;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create {email : Email untuk login CMS} {--name=Administrator : Nama yang ditampilkan}';

    protected $description = 'Create a Superadmin account; the password is asked for interactively';

    public function handle(): int
    {
        $email = mb_strtolower(trim($this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Email tidak valid.');

            return self::FAILURE;
        }
        if (User::where('email', $email)->exists()) {
            $this->error('Akun dengan email ini sudah ada. Tidak ada yang diubah.');

            return self::FAILURE;
        }
        $password = (string) $this->secret('Password (minimal '.config('install.minimum_password_length').' karakter)');
        if ($problem = AdminAccount::passwordProblem($password)) {
            $this->error($problem);

            return self::FAILURE;
        }
        if ($password !== $this->secret('Ulangi password')) {
            $this->error('Password tidak sama.');

            return self::FAILURE;
        }
        AdminAccount::create($email, $password, $this->option('name'));
        $this->info('Superadmin '.$email.' dibuat. Login di '.route('admin.login').'.');

        return self::SUCCESS;
    }
}
