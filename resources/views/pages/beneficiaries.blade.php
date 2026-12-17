<?php

use App\Models\Beneficiary;
use App\Models\YouthProgram;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Bénéficiaires')] class extends Component {
    use WithPagination;

    #[Url(as: 'programme')]
    public string $program = '';

    public string $municipality = '';
    public string $search = '';
    public bool $showForm = false;
    public bool $readOnly = false;
    public array $form = [];
    public array $programIds = [];

    #[Locked]
    public ?int $beneficiaryId = null;

    #[Locked]
    public ?int $version = null;

    public function boot(): void
    {
        Gate::authorize('beneficiaries.manage');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'municipality', 'program'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'municipality', 'program');
        $this->resetPage();
    }

    #[Computed]
    public function programs()
    {
        return YouthProgram::orderByDesc('starts_on')->orderBy('title')
            ->get(['id', 'title', 'starts_on', 'status']);
    }

    #[Computed]
    public function municipalities()
    {
        return Beneficiary::distinct()->orderBy('municipality')->pluck('municipality');
    }

    #[Computed]
    public function beneficiaries()
    {
        $query = Beneficiary::withCount('programs');
        if ($this->program === 'none') {
            $query->doesntHave('programs');
        } elseif ($this->program !== '') {
            $query->whereHas('programs', fn ($programs) => $programs->whereKey((int) $this->program));
        }
        if ($this->municipality !== '') {
            $query->where('municipality', $this->municipality);
        }
        $term = Str::squish($this->search);
        if (ctype_digit($term)) {
            $query->whereKey((int) $term);
        } elseif ($term !== '') {
            foreach (explode(' ', $term) as $word) {
                $query->where(function ($query) use ($word) {
                    $query->whereLike('last_name', "%{$word}%")->orWhereLike('first_name', "%{$word}%");
                });
            }
        }

        return $query->orderBy('last_name')->orderBy('first_name')->orderBy('id')->paginate(10);
    }

    public function openForm(?int $id = null, bool $readOnly = false): void
    {
        $this->resetValidation();
        $this->reset('form', 'programIds', 'version');
        $this->beneficiaryId = $id;
        $this->readOnly = $readOnly;
        if ($id !== null) {
            $person = Beneficiary::findOrFail($id);
            $this->version = $person->version;
            $this->form = $person->only($person->getFillable());
            $this->programIds = $person->programs()->allRelatedIds()->all();
        } elseif (ctype_digit($this->program) && $this->programs->contains('id', (int) $this->program)) {
            $this->programIds = [(int) $this->program];
        }
        $this->showForm = true;
    }

    public function save(): void
    {
        Gate::authorize('programs.enroll');
        foreach ($this->form as $key => $value) {
            if (is_string($value)) {
                $value = Str::squish($value);
                $this->form[$key] = $value === '' ? null : $value;
            }
        }

        $data = $this->validate([
            'form.last_name' => ['required', 'string', 'max:120'],
            'form.first_name' => ['nullable', 'string', 'max:120'],
            'form.municipality' => ['required', 'string', 'max:150'],
            'form.phone' => ['nullable', 'string', 'max:30', 'regex:/^[+()0-9 .-]*[0-9][+()0-9 .-]*$/'],
            'programIds' => ['array', 'list', Rule::exists(YouthProgram::class, 'id')],
            'programIds.*' => ['integer', 'distinct'],
        ], [
            'required' => 'Ce champ est obligatoire.',
            'max' => 'Limitez ce champ à :max caractères.',
            'form.phone.regex' => 'Vérifiez le numéro de téléphone.',
            'programIds.exists' => 'Un programme sélectionné est introuvable.',
            'programIds.*.distinct' => 'Ce programme est déjà sélectionné.',
            'programIds.*.integer' => 'Sélectionnez un programme valide.',
        ]);

        $person = DB::transaction(function () use ($data) {
            $person = new Beneficiary;
            if ($this->beneficiaryId !== null) {
                $person = Beneficiary::lockForUpdate()->findOrFail($this->beneficiaryId);
                if ($person->version !== $this->version) {
                    throw ValidationException::withMessages([
                        'conflict' => 'Cette fiche a changé. Rouvrez-la pour consulter la dernière version.',
                    ]);
                }
                $person->version++;
            }

            $person->fill($data['form'])->save();
            $person->programs()->sync($data['programIds']);

            return $person;
        });

        $this->reset('showForm', 'readOnly', 'beneficiaryId', 'version', 'form', 'programIds');
        $this->resetPage();
        session()->flash('notice', 'Fiche n° '.$person->id.' enregistrée.');
    }
}; ?>

<section class="mx-auto w-full max-w-6xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <flux:heading size="xl" level="1">Bénéficiaires</flux:heading>
        <flux:button variant="primary" icon="user-plus" wire:click="openForm">Ajouter un bénéficiaire</flux:button>
    </div>
    @if (session('notice'))
        <p role="status" class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{{ session('notice') }}</p>
    @endif
    <div class="grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-[1.5fr_2fr_1.2fr_auto]">
        <flux:input label="Rechercher" icon="magnifying-glass" placeholder="Nom, prénom ou n° de fiche" wire:model.live.debounce.300ms="search" />
        <flux:select label="Programme" wire:model.live="program">
            <option value="">Tous les bénéficiaires</option>
            <option value="none">Sans inscription</option>
            @foreach ($this->programs as $option)
                <option value="{{ $option->id }}">{{ $option->title }} · {{ $option->starts_on->format('d/m/Y') }}</option>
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
        <div class="hidden grid-cols-[2fr_1.4fr_1fr_9rem] gap-4 bg-zinc-50 px-5 py-3 text-sm font-medium lg:grid dark:bg-zinc-900">
            <span>Bénéficiaire</span><span>Commune</span><span>Inscriptions</span><span class="text-right">Actions</span>
        </div>
        <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @forelse ($this->beneficiaries as $person)
                <li wire:key="beneficiary-{{ $person->id }}" class="grid items-center gap-3 px-5 py-5 text-sm wrap-anywhere lg:grid-cols-[2fr_1.4fr_1fr_9rem] lg:gap-4">
                    <div>
                        <p class="font-semibold">{{ $person->last_name }} {{ $person->first_name }}</p>
                        <flux:text>Fiche n° {{ $person->id }}</flux:text>
                    </div>
                    <span>{{ $person->municipality }}</span>
                    <div>
                        <flux:badge size="sm" :color="$person->programs_count ? 'blue' : 'zinc'">
                            {{ $person->programs_count }} {{ $person->programs_count > 1 ? 'programmes' : 'programme' }}
                        </flux:badge>
                    </div>
                    <div class="flex gap-2 lg:justify-end">
                        <flux:button size="sm" wire:click="openForm({{ $person->id }}, true)">Consulter</flux:button>
                        <flux:button size="sm" icon="pencil-square" aria-label="Modifier la fiche n° {{ $person->id }}" wire:click="openForm({{ $person->id }})" />
                    </div>
                </li>
            @empty
                <li class="p-10 text-center">
                    <flux:icon.user-group class="mx-auto mb-3 size-9 text-zinc-400" />
                    <flux:heading>{{ $search !== '' || $program !== '' || $municipality !== '' ? 'Aucun bénéficiaire ne correspond à ces critères.' : 'Aucun bénéficiaire enregistré' }}</flux:heading>
                </li>
            @endforelse
        </ul>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <flux:text>{{ $this->beneficiaries->total() }} {{ $this->beneficiaries->total() > 1 ? 'bénéficiaires' : 'bénéficiaire' }}</flux:text>
        @if ($this->beneficiaries->hasPages())
            <div class="flex items-center gap-3">
                <flux:button size="sm" wire:click="previousPage" :disabled="$this->beneficiaries->onFirstPage()">Précédent</flux:button>
                <flux:text>{{ $this->beneficiaries->currentPage() }} / {{ $this->beneficiaries->lastPage() }}</flux:text>
                <flux:button size="sm" wire:click="nextPage" :disabled="! $this->beneficiaries->hasMorePages()">Suivant</flux:button>
            </div>
        @endif
    </div>

    <flux:modal name="beneficiary-record" wire:model="showForm" class="w-full md:max-w-2xl">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $beneficiaryId ? 'Fiche bénéficiaire n° '.$beneficiaryId : 'Ajouter un bénéficiaire' }}</flux:heading>
            <flux:error name="conflict" />
            <fieldset @disabled($readOnly) class="grid gap-4 sm:grid-cols-2">
                <flux:input label="Nom" wire:model="form.last_name" maxlength="120" required />
                <flux:input label="Prénoms" wire:model="form.first_name" maxlength="120" />
                <flux:input label="Commune de résidence" wire:model="form.municipality" maxlength="150" list="towns" required />
                <datalist id="towns">
                    @foreach ($this->municipalities as $town)
                        <option value="{{ $town }}"></option>
                    @endforeach
                </datalist>
                <flux:input label="Téléphone de contact" type="tel" wire:model="form.phone" maxlength="30" />
            </fieldset>
            @if ($showForm)
                <fieldset class="space-y-2">
                    <legend class="mb-2 text-sm font-medium">Programmes de jeunesse</legend>
                    <div class="max-h-56 space-y-3 overflow-y-auto">
                        @foreach ($this->programs as $option)
                            @if (! $readOnly || in_array($option->id, $programIds))
                                <label wire:key="enrollment-{{ $option->id }}" class="flex items-start gap-2 text-sm">
                                    @unless ($readOnly)
                                        <input type="checkbox" class="mt-1" wire:model="programIds" value="{{ $option->id }}">
                                    @endunless
                                    <span>{{ $option->title }} · {{ $option->starts_on->format('d/m/Y') }} · {{ App\Models\YouthProgram::STATUSES[$option->status] }}</span>
                                </label>
                            @endif
                        @endforeach
                        @if ($readOnly && empty($programIds))
                            <flux:text>Aucune inscription.</flux:text>
                        @elseif ($this->programs->isEmpty())
                            <flux:text>Aucun programme enregistré. Vous pourrez inscrire ce bénéficiaire plus tard.</flux:text>
                        @endif
                    </div>
                    <flux:error name="programIds" />
                    <flux:error name="programIds.*" />
                </fieldset>
            @endif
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
