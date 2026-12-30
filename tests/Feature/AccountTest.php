<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $password, int $exitCode): void
    {
        $this->artisan('user:create admin@example.com')
            ->expectsQuestion('Sandi (minimal 12 karakter)', $password)
            ->expectsQuestion('Ulangi sandi', $password)
            ->assertExitCode($exitCode);
    }

    public function test_command_creates_an_account_then_changes_its_password(): void
    {
        $this->createUser('sandi-pertama-panjang', 0);
        $this->createUser('sandi-kedua-panjang', 0);

        $this->assertDatabaseCount('users', 1);
        $this->assertTrue(Hash::check('sandi-kedua-panjang', User::first()->password));
    }

    public function test_command_refuses_a_short_password(): void
    {
        $this->createUser('hehe', 1);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_seeding_creates_no_account(): void
    {
        $this->seed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_migration_disables_the_old_default_password(): void
    {
        $user = User::create(['name' => 'Hehe', 'email' => 'hehe@hehe.com', 'password' => 'hehe']);

        $this->migration()->up();

        $this->assertFalse(Hash::check('hehe', $user->fresh()->password));
    }

    public function test_migration_leaves_a_changed_password_alone(): void
    {
        $user = User::create(['name' => 'Hehe', 'email' => 'hehe@hehe.com', 'password' => self::PASSWORD]);
        $before = $user->password;

        $this->migration()->up();

        $this->assertSame($before, $user->fresh()->password);
    }

    private function migration(): object
    {
        return require database_path('migrations/2026_12_29_000000_disable_default_seeded_password.php');
    }
}
