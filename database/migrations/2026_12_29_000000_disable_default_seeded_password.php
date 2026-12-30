<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Versi lama membuat akun contoh dengan sandi yang tertulis di README.
     * Sandi itu dinonaktifkan hanya bila belum pernah diganti. Akunnya tetap ada;
     * pasang sandi baru dengan: php artisan user:create hehe@hehe.com
     */
    public function up(): void
    {
        $user = DB::table('users')->where('email', 'hehe@hehe.com')->first();

        if ($user && Hash::check('hehe', $user->password)) {
            DB::table('users')->where('id', $user->id)->update([
                'password' => Hash::make(Str::random(64)),
                'remember_token' => null,
            ]);
        }
    }

    public function down(): void
    {
        // Sandi lama sengaja tidak dikembalikan.
    }
};
