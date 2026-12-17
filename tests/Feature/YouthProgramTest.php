<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use App\Models\YouthProgram;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class YouthProgramTest extends TestCase
{
    use RefreshDatabase;

    private function programData(): array
    {
        return [
            'title' => 'Jeunes citoyens',
            'manager' => 'Service jeunesse',
            'objectives' => 'Développer le bénévolat',
            'starts_on' => '2026-06-01',
            'ends_on' => '2026-07-01',
            'status' => 'planned',
            'progress' => 0,
        ];
    }

    public function test_only_youth_managers_can_access_programs(): void
    {
        $this->get(route('programs.index'))->assertRedirect(route('login'));
        foreach (Role::cases() as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            if ($role === Role::YouthManager) {
                $this->get(route('dashboard'))->assertSee(route('programs.index'));
                $this->get(route('programs.index'))->assertOk()->assertSee('Nouveau programme');
            } else {
                $this->get(route('programs.index'))->assertForbidden();
                Livewire::test('pages::programs')->assertForbidden();
            }
        }
    }

    public function test_manager_can_create_consult_update_and_filter_programs(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::YouthManager]));
        $page = Livewire::test('pages::programs')->call('openForm')
            ->set('form', $this->programData())->set('form.progress', 80)
            ->call('save')->assertHasNoErrors()->assertSee('Jeunes citoyens')->assertSee('0 %');
        $program = YouthProgram::sole();
        $this->assertSame(0, $program->progress);
        $page->call('openForm', $program->id, true)->assertSet('readOnly', true)
            ->assertSet('form.objectives', 'Développer le bénévolat')->assertSet('form.starts_on', '2026-06-01')
            ->set('readOnly', false)->set('form.status', 'ongoing')->set('form.progress', 45)
            ->call('save')->assertHasNoErrors()->assertSee('45 %')
            ->set('search', 'bénévolat')->assertSee('Jeunes citoyens')
            ->set('status', 'suspended')->assertDontSee('Jeunes citoyens')
            ->set('status', 'ongoing')->assertSee('Jeunes citoyens')
            ->set('search', 'absent')->assertDontSee('Jeunes citoyens')
            ->call('clearFilters')->assertSee('Jeunes citoyens')
            ->call('openForm', $program->id)->set('form.status', 'completed')->assertSet('form.progress', 100)
            ->call('save')->assertHasNoErrors()->assertSee('100 %');
        $this->assertSame(100, $program->refresh()->progress);
        $this->assertSame('completed', $program->status);
    }

    public function test_invalid_and_concurrent_changes_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::YouthManager]));
        $page = Livewire::test('pages::programs')->call('openForm')
            ->call('save')->assertHasErrors(['form.title', 'form.objectives', 'form.manager', 'form.starts_on', 'form.ends_on'])
            ->set('form', $this->programData())->set('form.ends_on', '2026-05-01')
            ->set('form.status', 'invalid')->set('form.progress', 101)
            ->call('save')->assertHasErrors(['form.status', 'form.progress', 'form.ends_on']);
        $this->assertDatabaseCount('youth_programs', 0);

        $program = YouthProgram::create($this->programData());
        $page->call('openForm', $program->id);
        Livewire::test('pages::programs')->call('openForm', $program->id)
            ->set('form.status', 'suspended')->set('form.progress', 30)
            ->call('save')->assertHasNoErrors();
        $page->set('form.status', 'cancelled')->call('save')->assertHasErrors('conflict');
        $this->assertSame('suspended', $program->refresh()->status);
        $this->assertSame(30, $program->progress);
    }
}
