<?php

namespace Tests;

use App\Models\City;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected const PASSWORD = 'sandi-uji-yang-panjang';

    protected function setUp(): void
    {
        parent::setUp();

        // Kunci sekali pakai; tidak ada rahasia di repositori.
        config([
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'jwt.secret' => Str::random(64),
        ]);

        Http::preventStrayRequests();
    }

    protected function user(string $email = 'uji@example.com'): User
    {
        return User::create(['name' => 'Uji', 'email' => $email, 'password' => self::PASSWORD]);
    }

    /** Lupakan pengguna yang tersimpan di guard agar permintaan berikutnya dinilai dari tokennya saja. */
    protected function withFreshToken(string $token): static
    {
        Auth::forgetGuards();

        return $this->withToken($token);
    }

    protected function seedRegions(): void
    {
        Province::insert([
            ['province_id' => 1, 'province' => 'Bali'],
            ['province_id' => 21, 'province' => 'Nanggroe Aceh Darussalam (NAD)'],
        ]);
        City::insert([
            ['city_id' => 1, 'province_id' => 21, 'province' => 'Nanggroe Aceh Darussalam (NAD)', 'type' => 'Kabupaten', 'city_name' => 'Aceh Barat', 'postal_code' => '23681'],
            ['city_id' => 2, 'province_id' => 21, 'province' => 'Nanggroe Aceh Darussalam (NAD)', 'type' => 'Kabupaten', 'city_name' => 'Aceh Barat Daya', 'postal_code' => '23764'],
            ['city_id' => 17, 'province_id' => 1, 'province' => 'Bali', 'type' => 'Kabupaten', 'city_name' => 'Badung', 'postal_code' => null],
        ]);
    }
}
