<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_admin_can_sign_in_and_manage_users(): void
    {
        $secret = 'Essai-DRJS-4829!';
        $this->artisan('drjs:create-admin')
            ->expectsQuestion('Nom complet', '  Aina Rabe  ')
            ->expectsQuestion('Adresse e-mail', ' AINA@example.test ')
            ->expectsQuestion('Mot de passe', $secret)
            ->expectsQuestion('Confirmez le mot de passe', $secret)
            ->assertSuccessful();

        $admin = User::sole();
        $this->assertSame('Aina Rabe', $admin->name);
        $this->assertSame('aina@example.test', $admin->email);
        $this->assertSame(Role::Administrator, $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertTrue($admin->hasVerifiedEmail());
        $this->assertTrue(Hash::check($secret, $admin->password));
        $this->post(route('login.store'), ['email' => $admin->email, 'password' => $secret]);
        $this->assertAuthenticatedAs($admin);
        $this->get(route('users.index'))->assertOk();
    }

    public function test_existing_admin_prevents_creation(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $this->artisan('drjs:create-admin')->assertFailed();
        $this->assertSame($admin->email, User::sole()->email);
    }

    public function test_an_existing_user_cannot_be_promoted_by_reusing_their_email(): void
    {
        $user = User::factory()->create(['role' => Role::Director]);
        $this->artisan('drjs:create-admin')
            ->expectsQuestion('Nom complet', 'Aina Rabe')
            ->expectsQuestion('Adresse e-mail', $user->email)
            ->assertFailed();
        $this->assertSame(Role::Director, User::sole()->role);
    }

    public function test_invalid_profile_is_rejected_before_password_entry(): void
    {
        foreach ([[' ', 'test@example.test'], ['Aina', 'invalide']] as [$name, $email]) {
            $this->artisan('drjs:create-admin')
                ->expectsQuestion('Nom complet', $name)
                ->expectsQuestion('Adresse e-mail', $email)
                ->assertFailed();
        }
        $this->assertDatabaseCount('users', 0);
    }

    public function test_invalid_password_or_confirmation_leaves_database_empty(): void
    {
        foreach ([['abc', 'abc'], ['Essai-DRJS-4829!', 'autre']] as [$password, $confirmation]) {
            $this->artisan('drjs:create-admin')
                ->expectsQuestion('Nom complet', 'Aina Rabe')
                ->expectsQuestion('Adresse e-mail', 'aina@example.test')
                ->expectsQuestion('Mot de passe', $password)
                ->expectsQuestion('Confirmez le mot de passe', $confirmation)
                ->assertFailed();
        }
        $this->assertDatabaseCount('users', 0);
    }
}
