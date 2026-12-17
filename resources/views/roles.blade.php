<x-layouts::app title="Rôles et permissions">
    <div class="mx-auto max-w-4xl space-y-6">
        <flux:heading size="xl">Rôles et permissions</flux:heading>
        <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @foreach (App\Enums\Role::cases() as $role)
                <section class="grid gap-3 py-5 md:grid-cols-3">
                    <flux:heading>{{ $role->label() }}</flux:heading>
                    <ul class="list-disc space-y-2 ps-5 text-sm md:col-span-2">
                        @foreach ($role->permissions() as $description)
                            <li>{{ $description }}</li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    </div>
</x-layouts::app>
