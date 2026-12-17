<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main>
        <div class="desk-top">
            <span>{{ config('app.name') }} <flux:icon.chevron-right /> {{ auth()->user()->role?->label() ?? 'Mon compte' }}</span>
            <time datetime="{{ now('Indian/Antananarivo')->toDateString() }}"><flux:icon.calendar-days /> {{ now('Indian/Antananarivo')->translatedFormat('l j F Y') }}</time>
        </div>
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
