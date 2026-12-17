<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\SportsActivity;
use App\Models\SportsOrganization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SportsActivityTest extends TestCase
{
    use RefreshDatabase;

    private function activityData(): array
    {
        $today = now('Indian/Antananarivo')->toDateString();

        return [
            'title' => 'Tournoi régional',
            'type' => 'competition',
            'discipline' => 'Basketball',
            'starts_on' => $today,
            'ends_on' => $today,
            'venue' => 'Gymnase municipal',
            'organizer' => 'Service des sports',
            'status' => 'planned',
        ];
    }

    public function test_only_sports_managers_can_access_activities(): void
    {
        $this->get(route('activities.index'))->assertRedirect(route('login'));
        foreach (Role::cases() as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            if ($role === Role::SportsManager) {
                $this->get(route('dashboard'))->assertSee(route('activities.index'));
                $this->get(route('activities.index'))->assertOk()->assertSee('Nouvelle activité');
            } else {
                $this->get(route('activities.index'))->assertForbidden();
                Livewire::test('pages::activities')->assertForbidden();
            }
        }
    }

    public function test_manager_can_edit_participants_and_track_status_changes(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::SportsManager]));
        $club = SportsOrganization::create([
            'name' => 'Club du Nord', 'municipality' => 'Antsiranana', 'discipline' => 'Basketball', 'type' => 'club',
        ]);
        $association = SportsOrganization::create([
            'name' => 'Association du Centre', 'municipality' => 'Antsirabe', 'discipline' => 'Basketball', 'type' => 'association',
        ]);
        $page = Livewire::test('pages::activities')->call('openForm')->assertSee('Club du Nord')
            ->set('form', $this->activityData())->set('participants', [(string) $club->id, (string) $association->id])
            ->call('save')->assertHasNoErrors()->assertSee('Tournoi régional')->assertSee('2 structures')
            ->set('search', 'Club du Nord')->assertSee('Tournoi régional')
            ->set('type', 'activity')->assertDontSee('Tournoi régional')
            ->set('type', 'competition')->assertSee('Tournoi régional');
        $activity = SportsActivity::sole();
        $page->call('openForm', $activity->id, true)->assertSee('Suivi des statuts')
            ->assertSee('Association du Centre')->set('readOnly', false)
            ->set('participants', [$association->id])->set('form.status', 'ongoing')
            ->call('save')->assertHasNoErrors()->assertSee('1 structure')
            ->call('openForm', $activity->id)->set('form.status', 'completed')
            ->call('save')->assertHasNoErrors()->assertSet('history', true)->assertSee('Tournoi régional')
            ->call('changeView', false)->assertDontSee('Tournoi régional')
            ->call('changeView', true)->set('status', 'cancelled')->assertDontSee('Tournoi régional')
            ->set('status', 'completed')->assertSee('Tournoi régional');
        $this->assertSame([$association->id], $activity->participants()->allRelatedIds()->all());
        $this->assertSame(['planned', 'ongoing', 'completed'], array_column($activity->refresh()->status_history, 'status'));
    }

    public function test_dates_participants_and_concurrent_changes_are_checked(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::SportsManager]));
        $page = Livewire::test('pages::activities')->call('openForm')
            ->call('save')->assertHasErrors(['form.title', 'form.venue', 'form.organizer'])
            ->set('form', $this->activityData())->set('form.ends_on', '2000-01-01')
            ->set('participants', [999])->call('save')->assertHasErrors(['form.ends_on', 'participants'])
            ->set('participants', [])->set('form.starts_on', '2000-01-01')->set('form.type', 'activity')
            ->call('save')->assertHasNoErrors()->assertSet('history', true);
        $activity = SportsActivity::sole();
        $page->call('openForm', $activity->id);
        Livewire::test('pages::activities')->call('openForm', $activity->id)
            ->set('form.status', 'cancelled')->call('save')->assertHasNoErrors();
        $page->set('form.status', 'completed')->call('save')->assertHasErrors('conflict');
        $this->assertSame('cancelled', $activity->refresh()->status);
        $this->assertDatabaseCount('activity_participants', 0);
    }
}
