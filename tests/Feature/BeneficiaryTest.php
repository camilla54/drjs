<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Beneficiary;
use App\Models\User;
use App\Models\YouthProgram;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BeneficiaryTest extends TestCase
{
    use RefreshDatabase;

    private function program(string $title): YouthProgram
    {
        return YouthProgram::create([
            'title' => $title, 'manager' => 'Service jeunesse', 'objectives' => 'Participation locale',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'ongoing', 'progress' => 50,
        ]);
    }

    public function test_only_youth_managers_can_access_beneficiaries(): void
    {
        $this->get(route('beneficiaries.index'))->assertRedirect(route('login'));
        foreach (Role::cases() as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            if ($role === Role::YouthManager) {
                $this->get(route('dashboard'))->assertSee(route('beneficiaries.index'));
                $this->get(route('beneficiaries.index'))->assertOk()->assertSee('Ajouter un bénéficiaire');
            } else {
                $this->get(route('beneficiaries.index'))->assertForbidden();
                Livewire::test('pages::beneficiaries')->assertForbidden();
            }
        }
    }

    public function test_manager_can_enroll_once_per_program_and_filter_and_edit_records(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::YouthManager]));
        $first = $this->program('Citoyenneté');
        $second = $this->program('Environnement');
        $page = Livewire::test('pages::beneficiaries')->call('openForm')
            ->set('form.last_name', 'Andria')->set('form.first_name', 'Aina')
            ->set('form.municipality', 'Antsirabe')->set('form.phone', '034 00 000 00')
            ->set('programIds', [(string) $first->id, (string) $second->id])
            ->call('save')->assertHasNoErrors()->assertSee('2 programmes')->assertSee('1 bénéficiaire');
        $person = Beneficiary::sole();
        $this->assertDatabaseCount('program_enrollments', 2);
        $this->get(route('programs.index'))->assertSee(route('beneficiaries.index', ['programme' => $first->id]));
        $page->call('openForm', $person->id, true)->assertSet('readOnly', true)
            ->assertSet('form.phone', '034 00 000 00')->set('readOnly', false)
            ->set('form.phone', '')->set('programIds', [$second->id])->call('save')->assertHasNoErrors()
            ->set('search', 'Aina Andria')->assertSee('Andria')
            ->set('municipality', 'Mahajanga')->assertDontSee('Andria')
            ->call('clearFilters')->set('program', (string) $first->id)->assertDontSee('Andria')
            ->set('program', (string) $second->id)->assertSee('Andria')
            ->set('program', 'none')->assertDontSee('Andria');
        $this->assertNull($person->refresh()->phone);
        $this->assertSame(0, $first->beneficiaries()->count());
        $this->assertSame(1, $second->beneficiaries()->count());
        Livewire::withQueryParams(['programme' => (string) $second->id])->test('pages::beneficiaries')
            ->assertSee('Andria')->call('openForm')->assertSet('programIds', [$second->id]);
    }

    public function test_invalid_enrollments_and_stale_updates_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::YouthManager]));
        $page = Livewire::test('pages::beneficiaries')->call('openForm')->assertSee('Aucun programme enregistré')
            ->set('form.phone', 'incorrect')->set('programIds', [999])
            ->call('save')->assertHasErrors(['form.last_name', 'form.municipality', 'form.phone', 'programIds']);
        $program = $this->program('Lecture');
        $page->set('form', ['last_name' => 'Test', 'municipality' => 'Mahajanga'])
            ->set('programIds', [$program->id, $program->id])->call('save')->assertHasErrors('programIds.0');
        $this->assertDatabaseCount('beneficiaries', 0);
        $page->set('programIds', [])->call('save')->assertHasNoErrors()->set('program', 'none')->assertSee('Test');
        $person = Beneficiary::sole();
        $page->call('openForm', $person->id);
        Livewire::test('pages::beneficiaries')->call('openForm', $person->id)
            ->set('programIds', [$program->id])->call('save')->assertHasNoErrors();
        $page->set('form.last_name', 'Autre')->call('save')->assertHasErrors('conflict');
        $this->assertSame('Test', $person->refresh()->last_name);
        $this->assertDatabaseCount('program_enrollments', 1);
    }
}
