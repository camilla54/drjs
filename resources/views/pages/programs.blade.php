<?php

use App\Models\YouthProgram;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Programmes de jeunesse')] class extends Component {
    use WithPagination;

    public string $search = '';
    public string $status = '';
    public bool $showForm = false;
    public bool $readOnly = false;
    public array $form = [];

    #[Locked]
    public ?int $programId = null;

    #[Locked]
    public ?int $version = null;

    public function boot(): void
    {
        Gate::authorize('programs.manage');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status'], true)) {
            $this->resetPage();
        }
        if ($property === 'form.status') {
            $this->applyFixedProgress();
            $this->resetValidation('form.progress');
        }
    }

    private function applyFixedProgress(): void
    {
        $status = $this->form['status'] ?? null;
        if (is_string($status) && isset(YouthProgram::FIXED_PROGRESS[$status])) {
            $this->form['progress'] = YouthProgram::FIXED_PROGRESS[$status];
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'status');
        $this->resetPage();
    }

    #[Computed]
    public function programs()
    {
        $query = YouthProgram::withCount('beneficiaries');
        $term = trim($this->search);
        if ($term !== '') {
            $query->where(function ($query) use ($term) {
                $query->whereLike('title', "%{$term}%")
                    ->orWhereLike('manager', "%{$term}%")
                    ->orWhereLike('objectives', "%{$term}%");
            });
        }
        if ($this->status !== '') {
            $query->where('status', $this->status);
        }

        return $query->orderByDesc('starts_on')->orderByDesc('id')->paginate(10);
    }

    public function openForm(?int $id = null, bool $readOnly = false): void
    {
        $this->resetValidation();
        $this->programId = $id;
        $this->version = null;
        $this->readOnly = $readOnly;
        $this->form = ['status' => 'planned', 'progress' => 0];
        if ($id !== null) {
            $program = YouthProgram::findOrFail($id);
            $this->version = $program->version;
            $this->form = $program->only($program->getFillable());
            $this->form['starts_on'] = $program->starts_on->toDateString();
            $this->form['ends_on'] = $program->ends_on->toDateString();
        }
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->form = array_map(fn ($value) => is_string($value) ? trim($value) : $value, $this->form);
        $this->applyFixedProgress();
        $data = $this->validate([
            'form.title' => ['required', 'string', 'max:255'],
            'form.objectives' => ['required', 'string', 'max:5000'],
            'form.manager' => ['required', 'string', 'max:255'],
            'form.starts_on' => ['required', 'date_format:Y-m-d'],
            'form.ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:form.starts_on'],
            'form.status' => ['required', 'string', Rule::in(array_keys(YouthProgram::STATUSES))],
            'form.progress' => ['required', 'integer', 'between:0,100'],
        ], [
            'required' => 'Ce champ est obligatoire.',
            'max' => 'Limitez ce champ à :max caractères.',
            'date_format' => 'Saisissez une date valide.',
            'form.ends_on.after_or_equal' => 'La date de fin doit être égale ou postérieure à la date de début.',
            'form.status.in' => 'Sélectionnez un statut valide.',
            'form.progress.integer' => 'Saisissez un nombre entier.',
            'form.progress.between' => 'Indiquez un avancement entre 0 et 100 %.',
        ])['form'];

        if ($this->programId === null) {
            YouthProgram::create($data);
        } else {
            $updated = YouthProgram::whereKey($this->programId)
                ->where('version', $this->version)
                ->update([...$data, 'version' => $this->version + 1]);
            if (! $updated) {
                $this->addError('conflict', 'Ce programme a changé. Rouvrez la fiche pour consulter la dernière version.');

                return;
            }
        }

        session()->flash('notice', 'Programme « '.$data['title'].' » enregistré.');
        $this->reset('showForm', 'programId', 'version', 'readOnly', 'form');
        $this->clearFilters();
    }
}; ?>

<section class="mx-auto w-full max-w-6xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <flux:heading size="xl" level="1">Programmes de jeunesse</flux:heading>
        <flux:button variant="primary" icon="plus" wire:click="openForm">Nouveau programme</flux:button>
    </div>
    @if (session('notice'))
        <p role="status" class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{{ session('notice') }}</p>
    @endif

    <div class="grid items-end gap-3 md:grid-cols-[2fr_1fr_auto]">
        <flux:input label="Rechercher" icon="magnifying-glass" placeholder="Intitulé, objectif ou responsable" wire:model.live.debounce.300ms="search" />
        <flux:select label="Statut" wire:model.live="status">
            <option value="">Tous les statuts</option>
            @foreach (App\Models\YouthProgram::STATUSES as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </flux:select>
        <flux:button variant="ghost" wire:click="clearFilters">Réinitialiser</flux:button>
    </div>

    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <div class="hidden grid-cols-[2fr_1.3fr_1.4fr_9rem] gap-5 bg-zinc-50 px-5 py-3 text-sm font-medium lg:grid dark:bg-zinc-900">
            <span>Programme et responsable</span><span>Période</span><span>Avancement</span><span class="text-right">Actions</span>
        </div>
        <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @forelse ($this->programs as $program)
                <li wire:key="program-{{ $program->id }}" class="grid items-center gap-4 p-5 text-sm wrap-anywhere lg:grid-cols-[2fr_1.3fr_1.4fr_9rem] lg:gap-5">
                    <div>
                        <p class="font-semibold">{{ $program->title }}</p>
                        <flux:text>{{ $program->manager }}</flux:text>
                        @can('beneficiaries.manage')
                            <flux:link :href="route('beneficiaries.index', ['programme' => $program->id])" wire:navigate>
                                {{ $program->beneficiaries_count }} {{ $program->beneficiaries_count > 1 ? 'bénéficiaires' : 'bénéficiaire' }}
                            </flux:link>
                        @endcan
                    </div>
                    <p>{{ $program->starts_on->format('d/m/Y') }} – {{ $program->ends_on->format('d/m/Y') }}</p>
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <flux:badge size="sm" :color="match ($program->status) { 'completed' => 'green', 'ongoing' => 'blue', 'suspended' => 'amber', default => 'zinc' }">
                                {{ App\Models\YouthProgram::STATUSES[$program->status] }}
                            </flux:badge>
                            <span class="tabular-nums">{{ $program->progress }} %</span>
                        </div>
                        <progress aria-label="Avancement de {{ $program->title }}" class="block h-2 w-full overflow-hidden rounded-full accent-blue-600" max="100" value="{{ $program->progress }}"></progress>
                    </div>
                    <div class="flex gap-2 lg:justify-end">
                        <flux:button size="sm" wire:click="openForm({{ $program->id }}, true)">Consulter</flux:button>
                        <flux:button size="sm" icon="pencil-square" aria-label="Modifier {{ $program->title }}" wire:click="openForm({{ $program->id }})" />
                    </div>
                </li>
            @empty
                <li class="p-10 text-center">
                    <flux:icon.clipboard-document-list class="mx-auto mb-3 size-9 text-zinc-400" />
                    <flux:heading>{{ $search !== '' || $status !== '' ? 'Aucun programme ne correspond à ces critères.' : 'Aucun programme enregistré' }}</flux:heading>
                </li>
            @endforelse
        </ul>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <flux:text>{{ $this->programs->total() }} {{ $this->programs->total() > 1 ? 'programmes' : 'programme' }}</flux:text>
        @if ($this->programs->hasPages())
            <div class="flex items-center gap-3">
                <flux:button size="sm" wire:click="previousPage" :disabled="$this->programs->onFirstPage()">Précédent</flux:button>
                <flux:text>{{ $this->programs->currentPage() }} / {{ $this->programs->lastPage() }}</flux:text>
                <flux:button size="sm" wire:click="nextPage" :disabled="! $this->programs->hasMorePages()">Suivant</flux:button>
            </div>
        @endif
    </div>

    <flux:modal name="program-record" wire:model="showForm" class="w-full md:max-w-2xl">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $readOnly ? 'Fiche du programme' : ($programId ? 'Modifier le programme' : 'Nouveau programme') }}</flux:heading>
            <flux:error name="conflict" />
            <fieldset @disabled($readOnly) class="grid gap-4 sm:grid-cols-2">
                <div class="space-y-4 sm:col-span-2">
                    <flux:input label="Intitulé du programme" wire:model="form.title" maxlength="255" required />
                    <flux:textarea label="Objectifs" wire:model="form.objectives" rows="4" maxlength="5000" required />
                    <flux:input label="Responsable du programme" wire:model="form.manager" maxlength="255" required />
                </div>
                <flux:input label="Date de début" type="date" wire:model="form.starts_on" required />
                <flux:input label="Date de fin" type="date" wire:model="form.ends_on" required />
                <flux:select label="Statut du programme" wire:model.live="form.status" required>
                    @foreach (App\Models\YouthProgram::STATUSES as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </flux:select>
                <flux:input label="Avancement (%)" type="number" min="0" max="100" step="1" wire:model="form.progress" :readonly="isset(App\Models\YouthProgram::FIXED_PROGRESS[$form['status'] ?? ''])" required />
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
