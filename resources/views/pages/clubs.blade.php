<?php

use App\Models\SportsOrganization;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Clubs et associations sportives')] class extends Component {
    use WithPagination;

    public string $search = '';
    public string $type = '';
    public string $discipline = '';
    public string $municipality = '';
    public bool $showForm = false;
    public bool $readOnly = false;
    public array $form = [];

    #[Locked]
    public ?int $organizationId = null;

    #[Locked]
    public ?int $version = null;

    public function boot(): void
    {
        Gate::authorize('clubs.manage');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'type', 'discipline', 'municipality'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'type', 'discipline', 'municipality');
        $this->resetPage();
    }

    #[Computed]
    public function disciplines()
    {
        return SportsOrganization::distinct()->orderBy('discipline')->pluck('discipline');
    }

    #[Computed]
    public function municipalities()
    {
        return SportsOrganization::distinct()->orderBy('municipality')->pluck('municipality');
    }

    #[Computed]
    public function organizations()
    {
        $query = SportsOrganization::query();
        $term = trim($this->search);
        if ($term !== '') {
            $query->where(function ($query) use ($term) {
                $query->whereLike('name', "%{$term}%")
                    ->orWhereLike('registration_number', "%{$term}%")
                    ->orWhereLike('contact_name', "%{$term}%");
            });
        }
        foreach (['type', 'discipline', 'municipality'] as $field) {
            if ($this->{$field} !== '') {
                $query->where($field, $this->{$field});
            }
        }

        return $query->orderBy('name')->orderBy('id')->paginate(10);
    }

    public function openForm(?int $id = null, bool $readOnly = false): void
    {
        $this->resetValidation();
        $this->organizationId = $id;
        $this->readOnly = $readOnly;
        $this->version = null;
        $this->form = ['type' => $this->type ?: 'club'];
        if ($id !== null) {
            $organization = SportsOrganization::findOrFail($id);
            $this->version = $organization->version;
            $this->form = $organization->only($organization->getFillable());
        }
        $this->showForm = true;
    }

    public function save(): void
    {
        foreach ($this->form as $key => $value) {
            if (is_string($value)) {
                $value = Str::squish($value);
                $this->form[$key] = $value === '' ? null : $value;
            }
        }
        if (is_string($this->form['registration_number'] ?? null)) {
            $this->form['registration_number'] = Str::upper($this->form['registration_number']);
        }

        $data = $this->validate([
            'form.name' => ['required', 'string', 'max:255'],
            'form.type' => ['required', 'string', Rule::in(array_keys(SportsOrganization::TYPES))],
            'form.discipline' => ['required', 'string', 'max:120'],
            'form.municipality' => ['required', 'string', 'max:150'],
            'form.registration_number' => ['nullable', 'string', 'max:100'],
            'form.address' => ['nullable', 'string', 'max:255'],
            'form.contact_name' => ['nullable', 'string', 'max:255'],
            'form.email' => ['nullable', 'string', 'email', 'max:255'],
            'form.phone' => ['nullable', 'string', 'max:30', 'regex:/^[+()0-9 .-]*[0-9][+()0-9 .-]*$/'],
        ], [
            'required' => 'Ce champ est obligatoire.',
            'max' => 'Limitez ce champ à :max caractères.',
            'form.type.in' => 'Choisissez un club ou une association sportive.',
            'form.email.email' => 'Saisissez une adresse e-mail valide.',
            'form.phone.regex' => 'Vérifiez le numéro de téléphone.',
        ])['form'];

        try {
            if ($this->organizationId === null) {
                SportsOrganization::create($data);
            } else {
                $updated = SportsOrganization::whereKey($this->organizationId)
                    ->where('version', $this->version)
                    ->update([...$data, 'version' => $this->version + 1]);
                if (! $updated) {
                    $this->addError('conflict', 'Cette fiche a changé. Fermez-la et rouvrez-la pour consulter la dernière version.');

                    return;
                }
            }
        } catch (UniqueConstraintViolationException) {
            $this->addError('form.registration_number', 'Ce numéro est déjà attribué à une structure.');

            return;
        }

        session()->flash('notice', 'Fiche enregistrée pour '.$data['name'].'.');
        $this->reset('showForm', 'form', 'organizationId', 'version', 'readOnly');
        $this->clearFilters();
    }
}; ?>

<section class="mx-auto w-full max-w-6xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <flux:heading size="xl" level="1">Clubs et associations sportives</flux:heading>
        <flux:button variant="primary" icon="plus" wire:click="openForm">Ajouter une structure</flux:button>
    </div>
    @if (session('notice'))
        <p role="status" class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{{ session('notice') }}</p>
    @endif
    <div class="grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-[2fr_1.3fr_1.3fr_1.3fr_auto]">
        <flux:input label="Rechercher" icon="magnifying-glass" placeholder="Nom, numéro ou responsable" wire:model.live.debounce.300ms="search" />
        <flux:select label="Type" wire:model.live="type">
            <option value="">Tous les types</option>
            @foreach (App\Models\SportsOrganization::TYPES as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </flux:select>
        <flux:select label="Discipline" wire:model.live="discipline">
            <option value="">Toutes les disciplines</option>
            @foreach ($this->disciplines as $sport)
                <option value="{{ $sport }}">{{ $sport }}</option>
            @endforeach
        </flux:select>
        <flux:select label="Commune" wire:model.live="municipality">
            <option value="">Toutes les communes</option>
            @foreach ($this->municipalities as $town)
                <option value="{{ $town }}">{{ $town }}</option>
            @endforeach
        </flux:select>
        <flux:button variant="ghost" wire:click="clearFilters">Réinitialiser</flux:button>
    </div>

    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <div class="hidden grid-cols-[2fr_1.2fr_1.2fr_9rem] gap-4 bg-zinc-50 px-5 py-3 text-sm font-medium lg:grid dark:bg-zinc-900">
            <span>Structure</span><span>Discipline</span><span>Commune</span><span class="text-right">Actions</span>
        </div>
        <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @forelse ($this->organizations as $organization)
                <li wire:key="club-{{ $organization->id }}" class="grid items-center gap-3 px-5 py-5 text-sm wrap-anywhere lg:grid-cols-[2fr_1.2fr_1.2fr_9rem] lg:gap-4">
                    <div>
                        <p class="font-semibold">{{ $organization->name }}</p>
                        <flux:text>
                            {{ App\Models\SportsOrganization::TYPES[$organization->type] }}
                            @if ($organization->registration_number !== null)
                                · {{ $organization->registration_number }}
                            @endif
                        </flux:text>
                    </div>
                    <div><flux:badge size="sm" color="blue">{{ $organization->discipline }}</flux:badge></div>
                    <p>{{ $organization->municipality }}</p>
                    <div class="flex gap-2 lg:justify-end">
                        <flux:button size="sm" wire:click="openForm({{ $organization->id }}, true)">Consulter</flux:button>
                        <flux:button size="sm" icon="pencil-square" aria-label="Modifier la fiche de {{ $organization->name }}" wire:click="openForm({{ $organization->id }})" />
                    </div>
                </li>
            @empty
                <li class="p-10 text-center">
                    <flux:icon.trophy class="mx-auto mb-3 size-9 text-zinc-400" />
                    <flux:heading>{{ $search !== '' || $type || $discipline || $municipality ? 'Aucune structure ne correspond à ces critères.' : 'Aucun club ou association enregistré' }}</flux:heading>
                </li>
            @endforelse
        </ul>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <flux:text>{{ $this->organizations->total() }} {{ $this->organizations->total() > 1 ? 'structures' : 'structure' }}</flux:text>
        @if ($this->organizations->hasPages())
            <div class="flex items-center gap-3">
                <flux:button size="sm" wire:click="previousPage" :disabled="$this->organizations->onFirstPage()">Précédent</flux:button>
                <flux:text>{{ $this->organizations->currentPage() }} / {{ $this->organizations->lastPage() }}</flux:text>
                <flux:button size="sm" wire:click="nextPage" :disabled="! $this->organizations->hasMorePages()">Suivant</flux:button>
            </div>
        @endif
    </div>

    <flux:modal name="organization-record" wire:model="showForm" class="w-full md:max-w-2xl">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $readOnly ? 'Fiche de la structure' : ($organizationId ? 'Modifier la structure' : 'Ajouter une structure') }}</flux:heading>
            <flux:error name="conflict" />
            <fieldset @disabled($readOnly) class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <flux:input label="Nom de la structure" wire:model="form.name" maxlength="255" required />
                </div>
                <flux:select label="Type de structure" wire:model="form.type" required>
                    @foreach (App\Models\SportsOrganization::TYPES as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </flux:select>
                <flux:input label="N° d’enregistrement" wire:model="form.registration_number" maxlength="100" />
                <flux:input label="Discipline principale" wire:model="form.discipline" list="sports" maxlength="120" required />
                <datalist id="sports">
                    @foreach ($this->disciplines as $sport)
                        <option value="{{ $sport }}"></option>
                    @endforeach
                </datalist>
                <flux:input label="Commune" wire:model="form.municipality" list="towns" maxlength="150" required />
                <datalist id="towns">
                    @foreach ($this->municipalities as $town)
                        <option value="{{ $town }}"></option>
                    @endforeach
                </datalist>
                <flux:input label="Adresse du siège" wire:model="form.address" maxlength="255" />
                <flux:input label="Nom du responsable" wire:model="form.contact_name" maxlength="255" />
                <flux:input label="Téléphone" type="tel" wire:model="form.phone" maxlength="30" />
                <flux:input label="Adresse e-mail" type="email" wire:model="form.email" maxlength="255" />
            </fieldset>
            <div class="flex justify-end gap-3">
                <flux:button type="button" wire:click="$set('showForm', false)">{{ $readOnly ? 'Fermer' : 'Annuler' }}</flux:button>
                @if ($readOnly)
                    <flux:button type="button" variant="primary" wire:click="$set('readOnly', false)">Modifier</flux:button>
                @else
                    <flux:button type="submit" variant="primary">Enregistrer</flux:button>
                @endif
            </div>
        </form>
    </flux:modal>
</section>
