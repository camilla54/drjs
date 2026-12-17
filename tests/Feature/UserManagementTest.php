<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_edits_and_filters_accounts(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $this->actingAs($admin)->get(route('users.index'))->assertOk()->assertSee($admin->email);

        $page = Livewire::test('pages::users')->call('openForm')
            ->set('name', 'Agent Test')->set('email', $admin->email)
            ->set('role', 'invalide')->set('password', 'Initial-secret-17')
            ->call('save')->assertHasErrors(['email', 'role', 'password'])
            ->set('email', 'agent@example.test')->set('role', Role::SportsManager->value)
            ->set('password_confirmation', 'Initial-secret-17')->call('save')->assertHasNoErrors()
            ->assertSee('agent@example.test')->assertSet('password', '');

        $user = User::whereEmail('agent@example.test')->firstOrFail();
        $this->assertTrue($user->is_active && $user->hasVerifiedEmail());
        $this->assertTrue(Hash::check('Initial-secret-17', $user->password));
        $page->call('openForm', $user->id)->set('role', Role::YouthManager->value)
            ->set('name', 'Responsable Test')->call('save')->assertHasNoErrors()
            ->set('search', 'Responsable Test')->assertSee($user->email)->assertDontSee('wire:key="user-'.$admin->id.'"', false)
            ->set('roleFilter', Role::SportsManager->value)->assertDontSee($user->email)
            ->set('roleFilter', Role::YouthManager->value)->assertSee($user->email)
            ->set('status', 'inactive')->assertDontSee($user->email)
            ->call('clearFilters')->assertSee($user->email);
        $this->assertSame(Role::YouthManager, $user->refresh()->role);
    }

    public function test_disabling_revokes_access_and_reactivation_allows_login(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $user = User::factory()->create(['role' => Role::Director]);
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert(['id' => 'existing', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $this->actingAs($admin);
        Livewire::test('pages::users')->call('setActive', $user->id, false)->assertSee('Réactiver');
        $this->assertDatabaseMissing('sessions', ['id' => 'existing']);
        $this->assertNull($user->refresh()->remember_token);
        $this->assertFalse($user->can('reports.view'));
        $this->assertNull(Auth::guard()->getProvider()->retrieveById($user->id));
        Auth::logout();
        $credentials = ['email' => $user->email, 'password' => 'password'];
        $this->post(route('login.store'), $credentials)->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($admin);
        Livewire::test('pages::users')->call('setActive', $user->id, true);
        Auth::logout();
        $this->post(route('login.store'), $credentials);
        $this->assertAuthenticatedAs($user);
    }

    public function test_access_is_restricted_and_self_lockout_is_blocked(): void
    {
        $this->get(route('users.index'))->assertRedirect(route('login'));
        $agent = User::factory()->create(['role' => Role::AdministrativeAgent]);
        $this->actingAs($agent)->get(route('users.index'))->assertForbidden();
        Livewire::test('pages::users')->assertForbidden();
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $this->actingAs($admin);
        Livewire::test('pages::users')->call('setActive', $admin->id, false)->assertForbidden();
        Livewire::test('pages::users')->call('openForm', $admin->id)
            ->set('role', Role::Director->value)->call('save')->assertForbidden();
        $this->assertTrue($admin->refresh()->can('users.manage'));
    }
}
