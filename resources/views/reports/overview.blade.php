<div class="numbers grid grid-flow-dense gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ([0 => 'users', 1 => 'envelope', 2 => 'trophy', 5 => 'user-group'] as $index => $icon)
        <article>
            <h2><flux:icon :name="$icon" />{{ $sections[$index]['title'] }}</h2>
            <strong>{{ number_format($sections[$index]['total'], 0, ',', ' ') }}</strong>
            <small>{{ $sections[$index]['basis'] }}</small>
        </article>
    @endforeach
</div>
@php
    $peak = max(3, ...array_column($months, 'incoming'), ...array_column($months, 'outgoing'));
    $step = ceil($peak / 3);
    $activities = $sections[3];
    $colors = ['#94D9C3', 'var(--series)', '#059669', '#C04444'];
    $stops = [];
    $angle = 0;
    foreach (array_values($activities['rows']) as $i => $count) {
        $next = $angle + 360 * $count / max(1, $activities['total']);
        $stops[] = $colors[$i].' '.$angle.'deg '.$next.'deg';
        $angle = $next;
    }
@endphp
<div class="plots grid grid-flow-dense gap-4">
    <article>
        <div class="flex flex-wrap justify-between gap-2">
            <h2>Suivi des courriers</h2>
            <div class="plot-key"><span>Entrants</span><span>Sortants</span></div>
        </div>
        <small>{{ $chartPeriod }}</small>
        <svg viewBox="0 0 500 185" class="mail-chart" aria-hidden="true">
            @for ($i = 0; $i <= 3; $i++)
                <text x="0" y="{{ 154 - 45*$i }}">{{ $i*$step }}</text>
                <path d="M44 {{ 150 - 45*$i }} H470" stroke="var(--line)" stroke-dasharray="4 4" />
            @endfor
            @foreach ($months as $i => $month)
                <text text-anchor="middle" x="{{ count($months) === 1 ? 257 : 44 + 426*$i/(count($months)-1) }}" y="177">{{ $month['label'] }}</text>
            @endforeach
            @foreach (['incoming' => 'var(--emerald)', 'outgoing' => 'var(--series)'] as $key => $color)
                @php
                    $points = [];
                    foreach ($months as $i => $month) {
                        $x = count($months) === 1 ? 257 : 44 + 426*$i/(count($months)-1);
                        $points[] = [$x, 150 - 45*$month[$key]/$step];
                    }
                @endphp
                <polyline points="{{ implode(' ', array_map(fn ($p) => implode(',', $p), $points)) }}" fill="none" stroke="{{ $color }}" stroke-width="3" stroke-linejoin="round"/>
                @foreach ($points as $i => [$x, $y])
                    <circle cx="{{ $x }}" cy="{{ $y }}" r="{{ $key === 'incoming' ? 6 : 4 }}" fill="{{ $color }}" stroke="var(--surface)">
                        <title>{{ $months[$i]['label'] }} · {{ $key === 'incoming' ? 'Entrants' : 'Sortants' }} · {{ $months[$i][$key] }}</title>
                    </circle>
                @endforeach
            @endforeach
        </svg>
        <table class="sr-only"><tr><th>Mois</th><th>Entrants</th><th>Sortants</th></tr>
            @foreach($months as $month)
                <tr><td>{{ $month['label'] }}</td><td>{{ $month['incoming'] }}</td><td>{{ $month['outgoing'] }}</td></tr>
            @endforeach
        </table>
    </article>
    <article>
        <h2>Activités sportives</h2>
        <div class="activity-mix">
            <div class="donut" style="background:{{ $activities['total'] ? 'conic-gradient('.implode(',', $stops).')' : 'var(--line)' }}">
                <div><strong>{{ $activities['total'] }}</strong><small>Activités</small></div>
            </div>
            <dl>
                @foreach($activities['rows'] as $label => $count)
                    <div><dt style="--swatch:{{ $colors[$loop->index] }}">{{ $label }}</dt><dd>{{ $count }}</dd></div>
                @endforeach
            </dl>
        </div>
    </article>
</div>
<article class="program-summary">
    <h2>Programmes de jeunesse <small>{{ $sections[4]['total'] }} au total</small></h2>
    @forelse ($recentPrograms as $program)
        <div>
            <span>{{ $program->title }}</span>
            <small>Début le {{ $program->starts_on->format('d/m/Y') }}</small>
            <span>{{ $program->beneficiaries_count }} {{ $program->beneficiaries_count > 1 ? 'inscrits' : 'inscrit' }}</span>
            <flux:badge size="sm" :color="match ($program->status) { 'completed', 'ongoing' => 'green', 'planned' => 'amber', default => 'zinc' }">{{ App\Models\YouthProgram::STATUSES[$program->status] }}</flux:badge>
        </div>
    @empty
        <small>Aucun programme sur cette période.</small>
    @endforelse
</article>
