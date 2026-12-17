<?php

use App\Models\SportsActivity;
use App\Models\SportsOrganization;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Activités et compétitions sportives')] class extends Component {
    use WithPagination;

    public string $search = '';
    public string $type = '';
    public string $status = '';
    public bool $history = false;
    public bool $showForm = false;
    public bool $readOnly = false;
    public array $form = [];
    public array $participants = [];

    #[Locked]
    public ?int $activityId = null;

    #[Locked]
    public ?int $version = null;

    #[Locked]
    public array $timeline = [];

    public function boot(): void
    {
        Gate::authorize('activities.manage');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'type', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function changeView(bool $history): void
    {
        $this->history = $history;
        $this->reset('search', 'type', 'status');
        $this->resetPage();
    }

    #[Computed]
    public function organizations()
    {
        return SportsOrganization::orderBy('name')->get(['id', 'name', 'municipality', 'discipline', 'registration_number']);
    }

    #[Computed]
    public function activities()
    {
        $query = SportsActivity::withCount('participants');
        $today = now('Indian/Antananarivo')->toDateString();
        if ($this->history) {
            Gate::authorize('activities.history');
            $query->where(function ($query) use ($today) {
                $query->whereIn('status', SportsActivity::CLOSED)->orWhere('ends_on', '<', $today);
            })->orderByDesc('ends_on');
        } else {
            $query->whereNotIn('status', SportsActivity::CLOSED)
                ->where('ends_on', '>=', $today)->orderBy('starts_on');
        }

        $term = trim($this->search);
        if ($term !== '') {
            $query->where(function ($query) use ($term) {
                $query->whereLike('title', "%{$term}%")
                    ->orWhereLike('discipline', "%{$term}%")
                    ->orWhereLike('organizer', "%{$term}%")
                    ->orWhereLike('venue', "%{$term}%")
                    ->orWhereHas('participants', fn ($clubs) => $clubs->whereLike('name', "%{$term}%"));
            });
        }
        if ($this->type !== '') {
            $query->where('type', $this->type);
        }
        if ($this->status !== '') {
            $query->where('status', $this->status);
        }

        return $query->orderByDesc('id')->paginate(10);
    }

    public function openForm(?int $id = null, bool $readOnly = false): void
    {
        $this->resetValidation();
        $this->reset('version', 'participants', 'timeline');
        $this->activityId = $id;
        $this->readOnly = $readOnly;
        $this->form = ['type' => 'activity', 'status' => 'planned'];
        if ($id !== null) {
            $activity = SportsActivity::findOrFail($id);
            $this->version = $activity->version;
            $this->form = $activity->only($activity->getFillable());
            $this->form['starts_on'] = $activity->starts_on->toDateString();
            $this->form['ends_on'] = $activity->ends_on->toDateString();
            $this->participants = $activity->participants()->allRelatedIds()->all();
            if (Gate::allows('activities.history')) {
                $this->timeline = $activity->status_history;
            }
        }
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->form = array_map(fn ($value) => is_string($value) ? trim($value) : $value, $this->form);
        $validated = $this->validate([
            'form.title' => ['required', 'string', 'max:255'],
            'form.type' => ['required', 'string', Rule::in(array_keys(SportsActivity::TYPES))],
            'form.discipline' => ['required', 'string', 'max:120'],
            'form.starts_on' => ['required', 'date_format:Y-m-d'],
            'form.ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:form.starts_on'],
            'form.venue' => ['required', 'string', 'max:255'],
            'form.organizer' => ['required', 'string', 'max:255'],
            'form.status' => ['required', 'string', Rule::in(array_keys(SportsActivity::STATUSES))],
            'participants' => ['array', 'list', Rule::exists(SportsOrganization::class, 'id')],
            'participants.*' => ['integer', 'distinct'],
        ], [
            'required' => 'Ce champ est obligatoire.',
            'max' => 'Limitez ce champ à :max caractères.',
            'date_format' => 'Saisissez une date valide.',
            'form.ends_on.after_or_equal' => 'La fin doit correspondre au jour de début ou à une date ultérieure.',
            'in' => 'Sélectionnez une option valide.',
            'participants.exists' => 'Une structure sélectionnée est introuvable.',
            'participants.*.distinct' => 'Cette structure participe déjà à l’activité.',
        ]);

        $data = $validated['form'];
        DB::transaction(function () use ($data, $validated) {
            $activity = new SportsActivity;
            if ($this->activityId !== null) {
                $activity = SportsActivity::lockForUpdate()->findOrFail($this->activityId);
                if ($activity->version !== $this->version) {
                    throw ValidationException::withMessages([
                        'conflict' => 'Cette fiche a changé. Rouvrez-la pour consulter la dernière version.',
                    ]);
                }
                $activity->version++;
            }
            $activity->fill($data);
            if ($activity->isDirty('status')) {
                $history = $activity->status_history ?? [];
                $history[] = ['status' => $activity->status, 'at' => now('Indian/Antananarivo')->format('d/m/Y à H:i')];
                $activity->status_history = $history;
            }
            $activity->save();
            $activity->participants()->sync($validated['participants']);
        });

        $this->changeView(in_array($data['status'], SportsActivity::CLOSED, true)
            || $data['ends_on'] < now('Indian/Antananarivo')->toDateString());
        $this->reset('showForm', 'form', 'participants', 'timeline', 'activityId', 'version', 'readOnly');
        session()->flash('notice', 'Fiche enregistrée pour « '.$data['title'].' ».');
    }
}; ?>

<section class="mx-auto w-full max-w-6xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <flux:heading size="xl" level="1">Activités et compétitions sportives</flux:heading>
        <flux:button variant="primary" icon="plus" wire:click="openForm">Nouvelle activité</flux:button>
    </div>
    @if (session('notice'))
        <p role="status" class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{{ session('notice') }}</p>
    @endif
    <div class="flex gap-2">
        <flux:button icon="calendar-days" :variant="$history ? 'ghost' : 'filled'" wire:click="changeView(false)">Programme</flux:button>
        @can('activities.history')
            <flux:button icon="clock" :variant="$history ? 'filled' : 'ghost'" wire:click="changeView(true)">Historique</flux:button>
        @endcan
    </div>
    <div class="grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-[2fr_1fr_1fr_auto]">
        <flux:input label="Rechercher" icon="magnifying-glass" placeholder="Activité, discipline, lieu, responsable ou club" wire:model.live.debounce.300ms="search" />
        <flux:select label="Type" wire:model.live="type">
            <option value="">Tous les types</option>
            @foreach (App\Models\SportsActivity::TYPES as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </flux:select>
        <flux:select label="Statut" wire:model.live="status">
            <option value="">Tous les statuts</option>
            @foreach (App\Models\SportsActivity::STATUSES as $key => $label)
                @if ($history || ! in_array($key, App\Models\SportsActivity::CLOSED, true))
                    <option value="{{ $key }}">{{ $label }}</option>
                @endif
            @endforeach
        </flux:select>
        <flux:button variant="ghost" wire:click="changeView({{ $history ? 'true' : 'false' }})">Réinitialiser</flux:button>
    </div>

    <ul class="divide-y divide-zinc-200 rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
        @forelse ($this->activities as $activity)
            <li wire:key="activity-{{ $activity->id }}" class="grid items-center gap-3 p-5 text-sm wrap-anywhere lg:grid-cols-[1fr_2fr_1.5fr_auto]">
                <div>
                    <p class="font-medium">{{ $activity->starts_on->format('d/m/Y') }}</p>
                    @if (! $activity->starts_on->isSameDay($activity->ends_on))
                        <flux:text>au {{ $activity->ends_on->format('d/m/Y') }}</flux:text>
                    @endif
                </div>
                <div>
                    <p class="font-semibold">{{ $activity->title }}</p>
                    <flux:text>{{ App\Models\SportsActivity::TYPES[$activity->type] }} · {{ $activity->discipline }}</flux:text>
                    <flux:text>{{ $activity->venue }}</flux:text>
                </div>
                <div class="space-y-1">
                    <flux:badge size="sm" :color="match ($activity->status) { 'completed' => 'green', 'ongoing' => 'amber', 'cancelled' => 'zinc', default => 'blue' }">
                        {{ App\Models\SportsActivity::STATUSES[$activity->status] }}
                    </flux:badge>
                    <flux:text>{{ $activity->participants_count }} {{ $activity->participants_count > 1 ? 'structures' : 'structure' }}</flux:text>
                </div>
                <div class="flex gap-2">
                    <flux:button size="sm" wire:click="openForm({{ $activity->id }}, true)">Consulter</flux:button>
                    <flux:button size="sm" icon="pencil-square" aria-label="Modifier {{ $activity->title }}" wire:click="openForm({{ $activity->id }})" />
                </div>
            </li>
        @empty
            <li class="p-10 text-center">
                <flux:icon.calendar-days class="mx-auto mb-3 size-9 text-zinc-400" />
                <flux:heading>{{ $search !== '' || $type || $status ? 'Aucune activité ne correspond à ces critères.' : ($history ? 'Aucune activité dans l’historique' : 'Aucune activité au programme') }}</flux:heading>
            </li>
        @endforelse
    </ul>
    @if ($this->activities->hasPages())
        <div class="flex items-center justify-end gap-3">
            <flux:button size="sm" wire:click="previousPage" :disabled="$this->activities->onFirstPage()">Précédent</flux:button>
            <flux:text>{{ $this->activities->currentPage() }} / {{ $this->activities->lastPage() }}</flux:text>
            <flux:button size="sm" wire:click="nextPage" :disabled="! $this->activities->hasMorePages()">Suivant</flux:button>
        </div>
    @endif

    <flux:modal name="activity-record" wire:model="showForm" class="w-full md:max-w-2xl">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $readOnly ? 'Fiche de l’activité' : ($activityId ? 'Modifier l’activité' : 'Nouvelle activité') }}</flux:heading>
            <flux:error name="conflict" />
            <fieldset @disabled($readOnly) class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <flux:input label="Intitulé" wire:model="form.title" maxlength="255" required />
                </div>
                <flux:select label="Type d’événement" wire:model="form.type" required>
                    @foreach (App\Models\SportsActivity::TYPES as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </flux:select>
                <flux:input label="Discipline" wire:model="form.discipline" maxlength="120" required />
                <flux:input label="Date de début" type="date" wire:model="form.starts_on" required />
                <flux:input label="Date de fin" type="date" wire:model="form.ends_on" required />
                <flux:input label="Lieu" wire:model="form.venue" maxlength="255" required />
                <flux:input label="Responsable" wire:model="form.organizer" maxlength="255" required />
                <flux:select label="Statut de l’activité" wire:model="form.status" required>
                    @foreach (App\Models\SportsActivity::STATUSES as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </flux:select>
            </fieldset>
            @if ($showForm)
                <fieldset class="space-y-2">
                    <legend class="mb-2 text-sm font-medium">Clubs et associations participants</legend>
                    <div class="max-h-44 space-y-2 overflow-y-auto">
                        @foreach ($this->organizations as $club)
                            @if (! $readOnly || in_array($club->id, $participants))
                                <label wire:key="participant-{{ $club->id }}" class="flex items-start gap-2 text-sm">
                                    @unless ($readOnly)
                                        <input type="checkbox" class="mt-1" wire:model="participants" value="{{ $club->id }}">
                                    @endunless
                                    <span>{{ $club->name }} · {{ $club->municipality }} · {{ $club->discipline }} {{ $club->registration_number }}</span>
                                </label>
                            @endif
                        @endforeach
                        @if ($readOnly && empty($participants))
                            <flux:text>Aucune structure inscrite.</flux:text>
                        @elseif ($this->organizations->isEmpty())
                            <flux:text>Le registre des clubs et associations est vide. Vous pourrez ajouter des participants plus tard.</flux:text>
                        @endif
                    </div>
                    <flux:error name="participants" />
                    <flux:error name="participants.*" />
                </fieldset>
            @endif
            @if ($readOnly && $timeline)
                <div class="space-y-2">
                    <flux:heading>Suivi des statuts</flux:heading>
                    @foreach (array_reverse($timeline) as $event)
                        <flux:text>{{ $event['at'] }} · {{ App\Models\SportsActivity::STATUSES[$event['status']] }}</flux:text>
                    @endforeach
                </div>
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
