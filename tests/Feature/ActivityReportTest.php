<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Beneficiary;
use App\Models\Correspondence;
use App\Models\SportsActivity;
use App\Models\SportsOrganization;
use App\Models\StaffMember;
use App\Models\User;
use App\Models\YouthProgram;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_director_can_view_statistics_and_reports(): void
    {
        $this->get(route('reports.download'))->assertRedirect(route('login'));
        foreach (Role::cases() as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            if ($role === Role::Director) {
                $this->get(route('dashboard'))->assertOk()->assertViewIs('reports.dashboard')
                    ->assertSee('Toutes les périodes')->assertSee('Télécharger le PDF');
                $this->get(route('reports.preview'))->assertOk()->assertHeader('Content-Type', 'application/pdf')
                    ->assertHeader('Content-Disposition', 'inline; filename="rapport-drjs-complet.pdf"');
            } else {
                $this->get(route('dashboard'))->assertOk()->assertViewIs('dashboard')->assertDontSee('Télécharger le PDF');
                $this->get(route('reports.preview'))->assertForbidden();
                $this->get(route('reports.download'))->assertForbidden();
            }
        }
    }

    public function test_period_counts_local_dates_overlaps_people_and_registrations(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Director]));
        $this->travelTo('2026-05-31 21:00:00');
        StaffMember::create(['matricule' => 'A01', 'last_name' => 'Test', 'position' => 'Agent', 'department' => 'Sports', 'status' => 'active']);
        SportsOrganization::create(['name' => 'Club A', 'type' => 'club', 'discipline' => 'Tennis', 'municipality' => 'Tana']);
        $person = Beneficiary::create(['last_name' => 'Test', 'municipality' => 'Tana']);
        foreach (['2026-06-01', '2026-06-30', '2026-07-01'] as $date) {
            Correspondence::create([
                'reference' => $date, 'mail_date' => $date, 'direction' => 'incoming',
                'subject' => 'Note', 'correspondent' => 'Test', 'status' => 'received',
            ]);
        }
        SportsActivity::forceCreate([
            'title' => 'Match', 'type' => 'competition', 'discipline' => 'Tennis',
            'starts_on' => '2026-05-29', 'ends_on' => '2026-06-01', 'venue' => 'Stade',
            'organizer' => 'Club A', 'status' => 'completed', 'status_history' => [],
        ]);

        $this->travelTo('2026-06-30 20:59:59');
        foreach (['A', 'B'] as $title) {
            $program = YouthProgram::create([
                'title' => $title, 'manager' => 'DRJS', 'objectives' => 'Lecture',
                'starts_on' => $title === 'A' ? '2026-05-01' : '2026-06-30',
                'ends_on' => '2026-07-01', 'status' => 'ongoing', 'progress' => 50,
            ]);
            $person->programs()->attach($program);
        }
        $this->travelTo('2026-06-30 21:00:00');
        $other = Beneficiary::create(['last_name' => 'Autre', 'municipality' => 'Tana']);
        $other->programs()->attach($program);

        $dates = ['from' => '2026-06-01', 'to' => '2026-06-30'];
        $page = $this->get(route('dashboard', $dates))->assertOk()->assertSee('Du 01/06/2026 au 30/06/2026')
            ->assertSee(route('reports.download', $dates));
        $this->assertSame([2], array_column($page->viewData('months'), 'incoming'));
        $this->assertSame([0], array_column($page->viewData('months'), 'outgoing'));
        $this->assertCount(2, $page->viewData('recentPrograms'));
        $sections = $page->viewData('sections');
        $this->assertSame([1, 2, 1, 1, 2, 1], array_column($sections, 'total'));
        $this->assertSame([1, 2], array_values($sections[5]['rows']));
        $this->assertSame(1, $sections[3]['rows']['Terminée']);
        $pdf = $this->get(route('reports.download', $dates))->assertOk()
            ->assertDownload('rapport-drjs-2026-06-01_2026-06-30.pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertStringEndsWith('%%EOF', trim($pdf->getContent()));
    }

    public function test_invalid_periods_are_rejected_on_screen_and_in_pdf(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Director]));
        foreach (['dashboard', 'reports.preview', 'reports.download'] as $route) {
            $this->getJson(route($route, ['from' => '2026-03-01']))->assertUnprocessable()->assertJsonValidationErrors('to');
            $this->getJson(route($route, ['from' => '2026-03-01', 'to' => '2026-02-28']))
                ->assertUnprocessable()->assertJsonValidationErrors('to');
        }
    }
}
