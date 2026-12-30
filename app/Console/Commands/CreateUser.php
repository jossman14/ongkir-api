<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateUser extends Command
{
    protected $signature = 'user:create {email : Email untuk masuk} {--name= : Nama akun baru}';

    protected $description = 'Buat akun, atau ganti sandi akun yang sudah ada';

    public function handle(): int
    {
        $email = $this->argument('email');

        $data = [
            'email' => $email,
            'password' => $this->secret('Sandi (minimal 12 karakter)'),
            'password_confirmation' => $this->secret('Ulangi sandi'),
        ];

        $validator = Validator::make($data, [
            'email' => 'required|email|max:100',
            'password' => 'required|string|min:12|confirmed',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->name = $this->option('name') ?? $user->name ?? strstr($email, '@', true);
        $user->password = $data['password']; // di-hash oleh cast 'hashed'
        $user->save();

        $this->info($user->wasRecentlyCreated ? 'Akun dibuat.' : 'Sandi diganti.');

        return self::SUCCESS;
    }
}
