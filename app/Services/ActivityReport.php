<?php

namespace App\Services;

use App\Models\Beneficiary;
use App\Models\Correspondence;
use App\Models\SportsActivity;
use App\Models\SportsOrganization;
use App\Models\StaffMember;
use App\Models\YouthProgram;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ActivityReport
{
    public const TIMEZONE = 'Indian/Antananarivo';

    public function dashboardDetails(array $filters): array
    {
        $end = isset($filters['to']) ? CarbonImmutable::parse($filters['to']) : CarbonImmutable::now(self::TIMEZONE);
        $first = $end->startOfMonth()->subMonths(5);
        $programs = YouthProgram::query()->withCount('beneficiaries');
        if (isset($filters['from'])) {
            $first = $first->max(CarbonImmutable::parse($filters['from'], $first->timezone));
            $programs->where('starts_on', '<', $end->addDay()->toDateString())
                ->where('ends_on', '>=', $filters['from']);
        }

        $months = [];
        for ($date = $first->startOfMonth(); $date <= $end; $date = $date->addMonth()) {
            $months[$date->format('Y-m')] = [
                'label' => $date->locale('fr')->translatedFormat('M'),
                'incoming' => 0,
                'outgoing' => 0,
            ];
        }
        $counts = Correspondence::query()
            ->where('mail_date', '>=', $first->toDateString())
            ->where('mail_date', '<', $end->addDay()->toDateString())
            ->selectRaw('SUBSTR(mail_date, 1, 7) AS period_key, direction, COUNT(*) AS amount')
            ->groupBy('period_key', 'direction')->get();
        foreach ($counts as $count) {
            $months[$count->period_key][$count->direction] = (int) $count->amount;
        }

        return [
            'months' => array_values($months),
            'chartPeriod' => $first->format('d/m/Y').' – '.$end->format('d/m/Y'),
            'recentPrograms' => $programs->latest('starts_on')->latest('id')->limit(3)->get(),
        ];
    }

    public function build(?string $from, ?string $to): array
    {
        $staff = StaffMember::query();
        $mail = Correspondence::query();
        $organizations = SportsOrganization::query();
        $activities = SportsActivity::query();
        $programs = YouthProgram::query();
        $people = Beneficiary::query();
        $enrollments = DB::table('program_enrollments');
        $period = 'Toutes les périodes';

        if ($from !== null && $to !== null) {
            $start = CarbonImmutable::parse($from, self::TIMEZONE);
            $end = CarbonImmutable::parse($to, self::TIMEZONE);
            $period = 'Du '.$start->format('d/m/Y').' au '.$end->format('d/m/Y');
            foreach ([$staff, $organizations, $people, $enrollments] as $query) {
                $query->where('created_at', '>=', $start->utc())
                    ->where('created_at', '<', $end->addDay()->utc());
            }
            $nextDay = $end->addDay()->toDateString();
            $mail->where('mail_date', '>=', $from)->where('mail_date', '<', $nextDay);
            foreach ([$activities, $programs] as $query) {
                $query->where('starts_on', '<', $nextDay)->where('ends_on', '>=', $from);
            }
        }

        $registrations = $enrollments->selectRaw('COUNT(*) AS total, COUNT(DISTINCT beneficiary_id) AS people')->first();

        return [
            'period' => $period,
            'filters' => array_filter(['from' => $from, 'to' => $to]),
            'generated' => now(self::TIMEZONE)->format('d/m/Y à H:i'),
            'sections' => [
                $this->section('Personnel', 'Fiches créées', $staff, 'status', StaffMember::STATUSES),
                $this->section('Courriers', 'Réception ou envoi', $mail, 'direction', ['incoming' => 'Entrants', 'outgoing' => 'Sortants']),
                $this->section('Structures sportives', 'Fiches créées', $organizations, 'type', ['club' => 'Clubs', 'association' => 'Associations sportives']),
                $this->section('Activités sportives', 'Activités et compétitions sur la période', $activities, 'status', SportsActivity::STATUSES),
                $this->section('Programmes de jeunesse', 'Programmes sur la période', $programs, 'status', YouthProgram::STATUSES),
                [
                    'title' => 'Bénéficiaires',
                    'basis' => 'Fiches créées',
                    'total' => $people->count(),
                    'rows' => [
                        'Personnes inscrites distinctes' => (int) $registrations->people,
                        'Inscriptions aux programmes' => (int) $registrations->total,
                    ],
                ],
            ],
            'notes' => [
                'Les activités et programmes sont inclus dès qu’ils couvrent au moins un jour de la période. Les statuts sont ceux du jour de consultation.',
                'Les inscriptions encore enregistrées sont comptées à leur date de création. Une personne inscrite à plusieurs programmes compte une seule fois parmi les personnes distinctes, même si sa fiche est antérieure.',
            ],
        ];
    }

    private function section(string $title, string $basis, Builder $query, string $field, array $labels): array
    {
        $counts = $query->select($field)->selectRaw('COUNT(*) AS amount')->groupBy($field)->pluck('amount', $field);
        $rows = [];
        foreach ($labels as $value => $label) {
            $rows[$label] = (int) $counts->get($value, 0);
        }

        return ['title' => $title, 'basis' => $basis, 'total' => array_sum($rows), 'rows' => $rows];
    }
}
