<?php

use App\Models\StaffMember;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Personnel')] class extends Component {
    use WithPagination;

    public string $search = '';
    public string $department = '';
    public string $status = '';
    public bool $showForm = false;
    public bool $readOnly = false;

    #[Locked]
    public ?int $memberId = null;

    public array $form = [];

    public function boot(): void
    {
        Gate::authorize('staff.manage');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'department', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'department', 'status');
        $this->resetPage();
    }

    #[Computed]
    public function departments()
    {
        return StaffMember::distinct()->orderBy('department')->pluck('department');
    }

    #[Computed]
    public function members()
    {
        $query = StaffMember::query();
        foreach (Str::of($this->search)->squish()->explode(' ') as $word) {
            if ($word !== '') {
                $query->where(function ($query) use ($word) {
                    $query->whereLike('matricule', "%{$word}%")
                        ->orWhereLike('last_name', "%{$word}%")
                        ->orWhereLike('first_name', "%{$word}%")
                        ->orWhereLike('position', "%{$word}%");
                });
            }
        }
        if ($this->department !== '') {
            $query->where('department', $this->department);
        }
        if ($this->status !== '') {
            $query->where('status', $this->status);
        }

        return $query->orderBy('last_name')->orderBy('first_name')->orderBy('id')->paginate(10);
    }

    public function openForm(?int $id = null, bool $readOnly = false): void
    {
        $this->resetValidation();
        $this->memberId = $id;
        $this->readOnly = $readOnly;
        $this->form = ['status' => 'active'];
        if ($id !== null) {
            $member = StaffMember::findOrFail($id);
            $this->form = $member->only($member->getFillable());
            $this->form['start_date'] = $member->start_date?->format('Y-m-d');
        }
        $this->showForm = true;
    }

    public function save(): void
    {
        foreach ($this->form as $key => $value) {
            if (is_string($value)) {
                $value = trim($value);
                $this->form[$key] = $value === '' ? null : $value;
            }
        }
        if (is_string($this->form['matricule'] ?? null)) {
            $this->form['matricule'] = Str::upper($this->form['matricule']);
        }
        $data = $this->validate([
            'form.matricule' => ['required', 'string', 'max:50', Rule::unique(StaffMember::class, 'matricule')->ignore($this->memberId)],
            'form.last_name' => ['required', 'string', 'max:120'],
            'form.first_name' => ['nullable', 'string', 'max:120'],
            'form.position' => ['required', 'string', 'max:150'],
            'form.department' => ['required', 'string', 'max:150'],
            'form.status' => ['required', Rule::in(array_keys(StaffMember::STATUSES))],
            'form.start_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'form.email' => ['nullable', 'email', 'max:255'],
            'form.phone' => ['nullable', 'string', 'max:30', 'regex:/^[+()0-9 .-]*[0-9][+()0-9 .-]*$/'],
        ], [
            'required' => 'Ce champ est obligatoire.',
            'max' => 'Limitez ce champ à :max caractères.',
            'form.matricule.unique' => 'Ce matricule est déjà attribué.',
            'form.start_date.date_format' => 'Saisissez une date valide.',
            'form.start_date.before_or_equal' => 'La date ne peut pas être dans le futur.',
            'form.status.in' => 'Sélectionnez un statut valide.',
            'form.email.email' => 'Saisissez une adresse e-mail valide.',
            'form.phone.regex' => 'Vérifiez le numéro de téléphone.',
        ])['form'];

        $member = $this->memberId === null ? new StaffMember : StaffMember::findOrFail($this->memberId);
        try {
            $member->fill($data)->save();
        } catch (UniqueConstraintViolationException) {
            $this->addError('form.matricule', 'Ce matricule est déjà attribué.');

            return;
        }

        $this->reset('showForm', 'form', 'memberId', 'readOnly');
        $this->clearFilters();
        session()->flash('notice', 'Dossier enregistré pour '.trim($member->last_name.' '.$member->first_name).'.');
    }
}; ?>

<section class="mx-auto w-full max-w-6xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <flux:heading size="xl" level="1">Personnel</flux:heading>
        <flux:button variant="primary" icon="user-plus" wire:click="openForm">Ajouter un agent</flux:button>
    </div>

    @if (session('notice'))
        <p role="status" class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{{ session('notice') }}</p>
    @endif
    <div class="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-[2fr_1.4fr_1fr_auto]">
        <flux:input label="Rechercher" icon="magnifying-glass" placeholder="Matricule, nom ou fonction" wire:model.live.debounce.300ms="search" />
        <flux:select label="Service" wire:model.live="department">
            <option value="">Tous les services</option>
            @foreach ($this->departments as $service)
                <option value="{{ $service }}">{{ $service }}</option>
            @endforeach
        </flux:select>
        <flux:select label="Statut" wire:model.live="status">
            <option value="">Tous les statuts</option>
            @foreach (App\Models\StaffMember::STATUSES as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </flux:select>
        <flux:button variant="ghost" wire:click="clearFilters">Réinitialiser</flux:button>
    </div>

    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <div class="hidden grid-cols-[2fr_2fr_1fr_8rem] gap-4 bg-zinc-50 px-5 py-3 text-sm font-medium lg:grid dark:bg-zinc-900">
            <span>Agent et matricule</span><span>Fonction et service</span><span>Statut</span><span class="text-right">Dossier</span>
        </div>
        <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @forelse ($this->members as $member)
                <li wire:key="agent-{{ $member->id }}" class="grid items-center gap-3 px-5 py-5 text-sm wrap-anywhere lg:grid-cols-[2fr_2fr_1fr_8rem] lg:gap-4">
                    <div>
                        <p class="font-semibold">{{ $member->last_name }} {{ $member->first_name }}</p>
                        <flux:text>{{ $member->matricule }}</flux:text>
                    </div>
                    <div>
                        <p>{{ $member->position }}</p>
                        <flux:text>{{ $member->department }}</flux:text>
                    </div>
                    <div>
                        <flux:badge size="sm" :color="match ($member->status) { 'active' => 'green', 'leave' => 'amber', default => 'zinc' }">
                            {{ App\Models\StaffMember::STATUSES[$member->status] }}
                        </flux:badge>
                    </div>
                    <div class="flex gap-2 lg:justify-end">
                        <flux:button size="sm" wire:click="openForm({{ $member->id }}, true)">Consulter</flux:button>
                        <flux:button size="sm" icon="pencil-square" aria-label="Modifier le dossier de {{ $member->last_name }}" wire:click="openForm({{ $member->id }})" />
                    </div>
                </li>
            @empty
                <li class="p-10 text-center">
                    <flux:icon.identification class="mx-auto mb-3 size-9 text-zinc-400" />
                    <flux:heading>{{ $search || $department || $status ? 'Aucun agent ne correspond à ces critères.' : 'Aucun dossier enregistré' }}</flux:heading>
                </li>
            @endforelse
        </ul>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <flux:text>{{ $this->members->total() }} {{ $this->members->total() > 1 ? 'agents' : 'agent' }}</flux:text>
        @if ($this->members->hasPages())
            <div class="flex items-center gap-3">
                <flux:button size="sm" wire:click="previousPage" :disabled="$this->members->onFirstPage()">Précédent</flux:button>
                <flux:text>{{ $this->members->currentPage() }} / {{ $this->members->lastPage() }}</flux:text>
                <flux:button size="sm" wire:click="nextPage" :disabled="! $this->members->hasMorePages()">Suivant</flux:button>
            </div>
        @endif
    </div>

    <flux:modal name="staff-record" wire:model="showForm" class="w-full md:max-w-2xl">
        <form wire:submit="save" class="space-y-6">
            <flux:heading size="lg">{{ $readOnly ? 'Dossier de l’agent' : ($memberId ? 'Modifier le dossier' : 'Ajouter un agent') }}</flux:heading>
            <fieldset @disabled($readOnly) class="grid gap-4 sm:grid-cols-2">
                <flux:input label="Matricule" maxlength="50" wire:model="form.matricule" required />
                <flux:select label="Statut" wire:model="form.status" required>
                    @foreach (App\Models\StaffMember::STATUSES as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </flux:select>
                <flux:input label="Nom" maxlength="120" wire:model="form.last_name" required />
                <flux:input label="Prénoms" maxlength="120" wire:model="form.first_name" />
                <flux:input label="Fonction" maxlength="150" wire:model="form.position" required />
                <flux:input label="Service" maxlength="150" list="known-departments" wire:model="form.department" required />
                <datalist id="known-departments">
                    @foreach ($this->departments as $service)
                        <option value="{{ $service }}"></option>
                    @endforeach
                </datalist>
                <flux:input type="date" label="Date de prise de fonction" wire:model="form.start_date" />
                <flux:input type="tel" label="Téléphone professionnel" maxlength="30" wire:model="form.phone" />
                <div class="sm:col-span-2">
                    <flux:input label="E-mail professionnel" type="email" maxlength="255" wire:model="form.email" />
                </div>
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
