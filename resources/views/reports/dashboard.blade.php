<x-layouts::app title="Tableau de bord">
    <section class="mx-auto max-w-7xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading level="1" size="xl">Tableau de bord</flux:heading>
                <flux:text>{{ $period }}</flux:text>
            </div>
            <div class="flex flex-wrap gap-2">
                @can('reports.view')
                    <flux:button icon="document-chart-bar" :href="route('reports.preview', $filters)" target="_blank" rel="noopener">Consulter le rapport</flux:button>
                @endcan
                @can('reports.export')
                    <flux:button variant="primary" icon="arrow-down-tray" :href="route('reports.download', $filters)" download>Télécharger le PDF</flux:button>
                @endcan
            </div>
        </div>
        <details class="period-filter" @if($errors->any()) open @endif>
            <summary><flux:icon.calendar-days /> Filtrer par période</summary>
        <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-start gap-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <div class="min-w-40 flex-1">
                <flux:input type="date" name="from" label="Du" :value="old('from', $filters['from'] ?? '')" />
            </div>
            <div class="min-w-40 flex-1">
                <flux:input type="date" name="to" label="Au" :value="old('to', $filters['to'] ?? '')" />
            </div>
            <div class="flex flex-wrap gap-2 sm:pt-7">
                <flux:button type="submit" variant="primary">Appliquer</flux:button>
                <flux:button :href="route('dashboard')" variant="ghost">Réinitialiser</flux:button>
            </div>
        </form>
        </details>
        @include('reports.overview')
        <details class="report-details">
        <summary>Répartition détaillée des indicateurs</summary>
        <div class="reports grid grid-flow-dense gap-4 md:grid-cols-2 2xl:grid-cols-3">
            @foreach ($sections as $section)
                <article class="space-y-5 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <flux:heading size="lg">{{ $section['title'] }}</flux:heading>
                            <flux:text size="sm">{{ $section['basis'] }}</flux:text>
                        </div>
                        <span class="text-3xl font-semibold tabular-nums">{{ $section['total'] }}</span>
                    </div>
                    @php($scale = max(1, $section['total'], ...array_values($section['rows'])))
                    <dl class="space-y-3">
                        @foreach ($section['rows'] as $label => $count)
                            <div class="grid grid-cols-[minmax(0,1.6fr)_1fr_auto] items-center gap-3 text-sm">
                                <dt>{{ $label }}</dt>
                                <dd class="col-span-2 grid grid-cols-subgrid items-center">
                                    <div aria-hidden="true" class="h-2 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-700">
                                        <div class="h-full rounded-full report-bar" style="width: {{ 100 * $count / $scale }}%"></div>
                                    </div>
                                    <span class="text-right font-medium tabular-nums">{{ $count }}</span>
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </article>
            @endforeach
        </div>
        </details>
        <div class="space-y-1">
            <flux:heading>Mode de calcul</flux:heading>
            @foreach ($notes as $note)
                <flux:text size="sm">{{ $note }}</flux:text>
            @endforeach
        </div>
    </section>
</x-layouts::app>
