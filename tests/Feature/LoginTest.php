<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $email, string $password, string $ip = '10.0.0.1')
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->postJson('/api/login', compact('email', 'password'));
    }

    public function test_login_returns_a_token(): void
    {
        $this->user();

        $this->login('uji@example.com', self::PASSWORD)
            ->assertOk()
            ->assertJsonStructure(['user' => ['id', 'name', 'email'], 'access_token', 'token_type', 'expires_in'])
            ->assertJsonPath('token_type', 'bearer')
            ->assertJsonPath('expires_in', 3600)
            ->assertJsonMissingPath('user.password');
    }

    public function test_unknown_email_looks_like_a_wrong_password(): void
    {
        $this->user();

        $wrong = $this->login('uji@example.com', 'salah');
        $unknown = $this->login('tidak-ada@example.com', 'salah');

        $wrong->assertUnauthorized();
        $unknown->assertUnauthorized();
        $this->assertSame($wrong->json(), $unknown->json());
    }

    public function test_unknown_email_still_spends_one_password_hash(): void
    {
        Hash::spy();

        $this->login('tidak-ada@example.com', 'salah')->assertUnauthorized();

        Hash::shouldHaveReceived('make')->once();
    }

    public function test_missing_or_non_string_fields_are_rejected(): void
    {
        $this->postJson('/api/login', [])->assertStatus(422)->assertJsonStructure(['email', 'password']);
        $this->postJson('/api/login', ['email' => ['a'], 'password' => 'x'])->assertStatus(422);
    }

    public function test_three_failures_block_the_fourth_attempt_until_the_window_ends(): void
    {
        $this->user();

        for ($i = 0; $i < 3; $i++) {
            $this->login('uji@example.com', 'salah')->assertUnauthorized();
        }

        $this->login('uji@example.com', self::PASSWORD)
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJsonPath('message', 'You have reached max login attempts. Please try again after 30 minutes.');

        $this->travel(31)->minutes();
        $this->login('uji@example.com', self::PASSWORD)->assertOk();
    }

    public function test_one_ip_cannot_lock_the_account_for_others(): void
    {
        $this->user();

        for ($i = 0; $i < 4; $i++) {
            $this->login('uji@example.com', 'salah', '10.0.0.66');
        }

        $this->login('uji@example.com', self::PASSWORD, '10.0.0.66')->assertStatus(429);
        $this->login('uji@example.com', self::PASSWORD, '10.0.0.7')->assertOk();
    }

    public function test_case_and_accent_variants_share_one_counter(): void
    {
        foreach (['uji@example.com', 'UJI@example.com', "uj\u{00ef}@example.com"] as $email) {
            $this->login($email, 'salah')->assertUnauthorized();
        }

        $this->login('Uji@Example.com', 'salah')->assertStatus(429);
    }

    public function test_one_ip_cannot_guess_across_many_emails(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->login("orang$i@example.com", 'salah')->assertUnauthorized();
        }

        $this->login('orang20@example.com', 'salah')->assertStatus(429);
    }

    public function test_successful_logins_and_invalid_requests_are_not_counted(): void
    {
        $this->user();

        for ($i = 0; $i < 25; $i++) {
            $this->postJson('/api/login', [])->assertStatus(422);
        }
        $this->login('uji@example.com', 'salah')->assertUnauthorized();
        $this->login('uji@example.com', 'salah')->assertUnauthorized();
        $this->login('uji@example.com', self::PASSWORD)->assertOk();

        for ($i = 0; $i < 3; $i++) {
            $this->login('uji@example.com', 'salah')->assertUnauthorized();
        }
    }

    public function test_forwarded_header_is_ignored_without_a_trusted_proxy(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->withHeader('X-Forwarded-For', "192.0.2.$i")->login("orang$i@example.com", 'salah');
        }

        $this->withHeader('X-Forwarded-For', '192.0.2.200')->login('lain@example.com', 'salah')->assertStatus(429);
    }

    public function test_trusted_proxy_passes_on_the_client_ip(): void
    {
        config(['app.trusted_proxies' => '10.0.0.1']);

        for ($i = 0; $i < 21; $i++) {
            $this->withHeader('X-Forwarded-For', "192.0.2.$i")->login("orang$i@example.com", 'salah')->assertUnauthorized();
        }
    }
}
