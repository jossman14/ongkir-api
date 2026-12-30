<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TokenTest extends TestCase
{
    use RefreshDatabase;

    public static function protectedEndpoints(): array
    {
        return [
            'register' => ['post', '/api/register'],
            'logout' => ['post', '/api/logout'],
            'refresh' => ['post', '/api/refresh'],
            'provinsi' => ['get', '/api/search/provinces'],
            'detail provinsi' => ['get', '/api/search/provinces/1'],
            'kota' => ['get', '/api/search/cities'],
            'detail kota' => ['get', '/api/search/cities/1'],
        ];
    }

    private function token(): string
    {
        $this->user();

        return $this->postJson('/api/login', ['email' => 'uji@example.com', 'password' => self::PASSWORD])
            ->json('access_token');
    }

    #[DataProvider('protectedEndpoints')]
    public function test_endpoint_rejects_missing_invalid_and_expired_tokens(string $method, string $uri): void
    {
        $this->json($method, $uri)->assertUnauthorized()->assertJsonPath('message', 'Token is absent.');

        $this->withToken('bukan.token.jwt')->json($method, $uri)
            ->assertUnauthorized()->assertJsonPath('message', 'Token is invalid.');

        $token = $this->token();
        $this->travel(61)->minutes();

        $this->withFreshToken($token)->json($method, $uri)
            ->assertUnauthorized()->assertJsonPath('message', 'Token has expired.');
    }

    public function test_logout_revokes_the_token(): void
    {
        $token = $this->token();

        $this->withFreshToken($token)->postJson('/api/logout')->assertOk();
        $this->withFreshToken($token)->getJson('/api/search/cities')->assertUnauthorized();
    }

    public function test_refresh_replaces_the_token(): void
    {
        $token = $this->token();

        $new = $this->withFreshToken($token)->postJson('/api/refresh')
            ->assertOk()
            ->assertJsonStructure(['user' => ['email'], 'authorisation' => ['token', 'type']])
            ->json('authorisation.token');

        $this->withFreshToken($token)->getJson('/api/search/cities')->assertUnauthorized();
        $this->withFreshToken($new)->getJson('/api/search/cities')->assertOk();
    }

    public function test_signed_in_user_can_register_another_account(): void
    {
        $response = $this->withFreshToken($this->token())->postJson('/api/register', [
            'name' => 'Baru',
            'email' => 'baru@example.com',
            'password' => 'sandi-baru-yang-panjang',
            'password_confirmation' => 'sandi-baru-yang-panjang',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'User successfully registered')
            ->assertJsonPath('user.email', 'baru@example.com')
            ->assertJsonStructure(['token', 'token_type', 'expires_in'])
            ->assertJsonMissingPath('user.password');
        $this->assertTrue(Hash::check('sandi-baru-yang-panjang', User::where('email', 'baru@example.com')->value('password')));
    }

    public function test_register_reports_validation_errors(): void
    {
        $this->withFreshToken($this->token())->postJson('/api/register', [
            'name' => 'B',
            'email' => 'uji@example.com',
            'password' => 'pendek',
        ])->assertStatus(400)->assertJsonStructure(['name', 'email', 'password']);

        $this->assertDatabaseCount('users', 1);
    }
}
