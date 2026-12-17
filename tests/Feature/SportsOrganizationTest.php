<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\SportsOrganization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SportsOrganizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_sports_managers_can_open_the_register(): void
    {
        $this->get(route('clubs.index'))->assertRedirect(route('login'));
        foreach (Role::cases() as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            if ($role === Role::SportsManager) {
                $this->get(route('dashboard'))->assertSee(route('clubs.index'));
                $this->get(route('clubs.index'))->assertOk()->assertSee('Ajouter une structure');
            } else {
                $this->get(route('clubs.index'))->assertForbidden();
                Livewire::test('pages::clubs')->assertForbidden();
            }
        }
    }

    public function test_manager_can_register_consult_edit_and_filter_both_types(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::SportsManager]));
        $page = Livewire::test('pages::clubs')->call('openForm')
            ->set('form.name', 'Club du Nord')->set('form.discipline', 'Basketball')
            ->set('form.municipality', 'Antsiranana')->set('form.registration_number', ' sp-01 ')
            ->set('form.contact_name', 'Aina')->set('form.phone', '034 00 000 00')
            ->call('save')->assertHasNoErrors()->assertSee('SP-01');
        $club = SportsOrganization::sole();
        $page->call('openForm', $club->id, true)->assertSet('readOnly', true)
            ->assertSet('form.contact_name', 'Aina')->set('readOnly', false)
            ->set('form.phone', '')->set('form.name', 'Club du Littoral')
            ->call('save')->assertHasNoErrors()->assertSee('Club du Littoral')
            ->call('openForm')->set('form.name', 'Association du Centre')
            ->set('form.type', 'association')->set('form.municipality', 'Antsirabe')
            ->set('form.discipline', 'Athlétisme')->set('form.registration_number', 'sp-01')
            ->call('save')->assertHasErrors('form.registration_number')
            ->set('form.registration_number', '')->call('save')->assertHasNoErrors()
            ->set('type', 'association')->assertSee('Association du Centre')->assertDontSee('Club du Littoral')
            ->set('municipality', 'Antsirabe')->set('discipline', 'Basketball')
            ->assertDontSee('Association du Centre')->assertDontSee('Club du Littoral')
            ->set('discipline', 'Athlétisme')->assertSee('Association du Centre')
            ->call('clearFilters')->set('search', 'Aina')->assertSee('Club du Littoral')
            ->assertDontSee('Association du Centre')->set('search', 'SP-01')->assertSee('Club du Littoral');
        $this->assertNull($club->refresh()->phone);
        $this->assertDatabaseCount('sports_organizations', 2);
    }

    public function test_validation_and_concurrent_edits_preserve_the_last_saved_record(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::SportsManager]));
        $page = Livewire::test('pages::clubs')->call('openForm')
            ->set('form.type', 'invalid')->set('form.email', 'invalid')->set('form.phone', 'abc')
            ->call('save')->assertHasErrors([
                'form.name', 'form.type', 'form.discipline', 'form.municipality', 'form.email', 'form.phone',
            ]);
        $club = SportsOrganization::create([
            'name' => 'Club A', 'type' => 'club', 'discipline' => 'Tennis', 'municipality' => 'Mahajanga',
        ]);
        $page->call('openForm', $club->id);
        Livewire::test('pages::clubs')->call('openForm', $club->id)
            ->set('form.name', 'Club B')->call('save')->assertHasNoErrors();
        $page->set('form.name', 'Club C')->call('save')->assertHasErrors('conflict');
        $this->assertSame('Club B', $club->refresh()->name);
    }
}
