<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\StaffMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StaffTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_administrative_agents_can_access_staff(): void
    {
        $this->get(route('staff.index'))->assertRedirect(route('login'));
        foreach (Role::cases() as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            if ($role === Role::AdministrativeAgent) {
                $this->get(route('staff.index'))->assertOk()->assertSee('Ajouter un agent')->assertSee('Gestion Interne DRJS');
            } else {
                $this->get(route('staff.index'))->assertForbidden();
                Livewire::test('pages::staff')->assertForbidden();
            }
        }
    }

    public function test_staff_records_can_be_created_filtered_viewed_and_updated(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::AdministrativeAgent]));
        $page = Livewire::test('pages::staff')->call('openForm')
            ->call('save')->assertHasErrors(['form.matricule', 'form.last_name', 'form.position', 'form.department'])
            ->set('form.matricule', ' drjs-01 ')->set('form.last_name', 'Andria')
            ->set('form.first_name', 'Aina')->set('form.department', 'Sports')
            ->set('form.position', 'Secrétaire')->set('form.start_date', '2024-06-12')
            ->set('form.email', 'aina@example.test')->call('save')->assertHasNoErrors()
            ->assertSee('DRJS-01')->assertSee('Andria');
        $member = StaffMember::sole();
        $page->call('openForm', $member->id, true)->assertSet('readOnly', true)
            ->assertSet('form.email', 'aina@example.test')->assertSet('form.start_date', '2024-06-12')
            ->set('readOnly', false)->set('form.status', 'leave')->set('form.start_date', '')
            ->call('save')->assertHasNoErrors()
            ->set('search', 'Aina Andria')->assertSee('DRJS-01')
            ->set('department', 'Sports')->set('status', 'active')->assertDontSee('DRJS-01')
            ->set('status', 'leave')->assertSee('DRJS-01')
            ->set('department', 'Jeunesse')->assertDontSee('DRJS-01')
            ->call('clearFilters')->assertSee('DRJS-01')
            ->call('openForm')->set('form.matricule', 'drjs-01')
            ->set('form.status', 'invalid')->set('form.email', 'invalid')
            ->set('form.start_date', '2099-01-01')->call('save')
            ->assertHasErrors(['form.matricule', 'form.email', 'form.status', 'form.start_date']);
        $this->assertNull($member->refresh()->start_date);
        $this->assertSame('leave', $member->status);
        $this->assertDatabaseCount('staff_members', 1);
        $this->assertDatabaseCount('users', 1);
    }
}
