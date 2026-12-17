<?php

use App\Models\Correspondence;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Courriers')] class extends Component {
    use WithPagination;

    public string $search = '';
    public string $direction = '';
    public string $status = '';
    public bool $showForm = false;
    public bool $readOnly = false;
    public array $form = ['direction' => 'incoming'];

    #[Locked]
    public ?int $recordId = null;

    #[Locked]
    public ?string $original = null;

    public function boot(): void
    {
        Gate::authorize('mail.manage');
    }

    public function updated(string $property): void
    {
        if ($property === 'direction') {
            $this->reset('status');
        }
        if (in_array($property, ['search', 'direction', 'status'], true)) {
            $this->resetPage();
        }
        if ($property === 'form.direction') {
            $this->form['status'] = array_key_first($this->formStatuses);
            $this->resetValidation();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'direction', 'status');
        $this->resetPage();
    }

    #[Computed]
    public function formStatuses(): array
    {
        return Correspondence::STATUSES[$this->form['direction'] ?? ''] ?? [];
    }

    #[Computed]
    public function records()
    {
        $query = Correspondence::query();
        $term = trim($this->search);
        if ($term !== '') {
            $query->where(function ($query) use ($term) {
                $query->whereLike('reference', "%{$term}%")
                    ->orWhereLike('subject', "%{$term}%")
                    ->orWhereLike('correspondent', "%{$term}%")
                    ->orWhereLike('department', "%{$term}%");
            });
        }
        if ($this->direction !== '') {
            $query->where('direction', $this->direction);
        }
        if ($this->status !== '') {
            $query->where('status', $this->status);
        }

        return $query->orderByDesc('mail_date')->orderByDesc('id')->paginate(10);
    }

    public function openForm(?int $id = null, bool $readOnly = false): void
    {
        $this->resetValidation();
        $this->recordId = $id;
        $this->readOnly = $readOnly;
        if ($id === null) {
            $direction = $this->direction === 'outgoing' ? 'outgoing' : 'incoming';
            $this->form = [
                'direction' => $direction,
                'status' => array_key_first(Correspondence::STATUSES[$direction]),
                'mail_date' => now('Indian/Antananarivo')->toDateString(),
            ];
        } else {
            $record = Correspondence::findOrFail($id);
            $this->form = $record->only($record->getFillable());
            $this->form['mail_date'] = $record->mail_date->toDateString();
            $this->original = $this->fingerprint($record);
        }
        $this->showForm = true;
    }

    private function fingerprint(Correspondence $record): string
    {
        return hash('sha256', serialize($record->getRawOriginal()));
    }

    public function save(): void
    {
        foreach ($this->form as $key => $value) {
            if (is_string($value)) {
                $this->form[$key] = trim($value);
            }
        }
        if (is_string($this->form['reference'] ?? null)) {
            $this->form['reference'] = Str::upper($this->form['reference']);
        }

        $data = $this->validate([
            'form.direction' => ['required', 'string', Rule::in(array_keys(Correspondence::DIRECTIONS))],
            'form.reference' => ['required', 'string', 'max:100'],
            'form.mail_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Indian/Antananarivo')->toDateString()],
            'form.subject' => ['required', 'string', 'max:255'],
            'form.correspondent' => ['required', 'string', 'max:255'],
            'form.department' => ['nullable', 'string', 'max:150'],
            'form.status' => ['required', Rule::in(array_keys($this->formStatuses))],
            'form.notes' => ['nullable', 'string', 'max:3000'],
        ], [
            'required' => 'Ce champ est obligatoire.',
            'max' => 'Limitez ce champ à :max caractères.',
            'form.direction.in' => 'Choisissez un sens valide.',
            'form.status.in' => 'Ce statut ne correspond pas au sens du courrier.',
            'form.mail_date.date_format' => 'Saisissez une date valide.',
            'form.mail_date.before_or_equal' => 'La date ne peut pas être dans le futur.',
        ])['form'];

        try {
            DB::transaction(function () use ($data) {
                if ($this->recordId === null) {
                    Correspondence::create($data);

                    return;
                }

                $record = Correspondence::lockForUpdate()->findOrFail($this->recordId);
                if ($this->original !== $this->fingerprint($record)) {
                    throw ValidationException::withMessages([
                        'conflict' => 'Ce courrier a été modifié entre-temps. Fermez la fiche et rouvrez-la pour consulter les changements.',
                    ]);
                }
                $record->update($data);
            });
        } catch (UniqueConstraintViolationException) {
            $this->addError('form.reference', 'Cette référence existe déjà dans ce registre.');

            return;
        }

        session()->flash('notice', 'Courrier '.$data['reference'].' enregistré.');
        if ($this->recordId === null) {
            $this->clearFilters();
        }
        $this->reset('showForm', 'form', 'recordId', 'original', 'readOnly');
        $this->resetPage();
    }
}; ?>

<section class="mx-auto w-full max-w-6xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <flux:heading size="xl" level="1">Courriers</flux:heading>
        <flux:button variant="primary" icon="plus" wire:click="openForm">Nouveau courrier</flux:button>
    </div>
    @if (session('notice'))
        <p role="status" class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{{ session('notice') }}</p>
    @endif

    <div class="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1.3fr_auto]">
        <flux:input label="Rechercher" icon="magnifying-glass" placeholder="Référence, objet, correspondant ou service" wire:model.live.debounce.300ms="search" />
        <flux:select label="Sens" wire:model.live="direction">
            <option value="">Tous les courriers</option>
            <option value="incoming">Entrants</option>
            <option value="outgoing">Sortants</option>
        </flux:select>
        <flux:select label="Statut" wire:key="filter-{{ $direction }}" wire:model.live="status">
            <option value="">Tous les statuts</option>
            @foreach (App\Models\Correspondence::STATUSES as $type => $options)
                @if ($direction === '' || $direction === $type)
                    @foreach ($options as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                @endif
            @endforeach
        </flux:select>
        <flux:button variant="ghost" wire:click="clearFilters">Réinitialiser</flux:button>
    </div>

    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <div class="hidden grid-cols-[1fr_2fr_1.4fr_1.2fr_9rem] gap-4 bg-zinc-50 px-5 py-3 text-sm font-medium lg:grid dark:bg-zinc-900">
            <span>Date et sens</span><span>Objet et référence</span><span>Correspondant</span><span>Statut</span><span class="text-right">Actions</span>
        </div>
        <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @forelse ($this->records as $record)
                <li wire:key="mail-{{ $record->id }}" class="grid items-center gap-3 px-5 py-5 text-sm wrap-anywhere lg:grid-cols-[1fr_2fr_1.4fr_1.2fr_9rem] lg:gap-4">
                    <div>
                        <p>{{ $record->mail_date->format('d/m/Y') }}</p>
                        <flux:text>{{ App\Models\Correspondence::DIRECTIONS[$record->direction] }}</flux:text>
                    </div>
                    <div>
                        <p class="font-semibold">{{ $record->subject }}</p>
                        <flux:text>{{ $record->reference }}</flux:text>
                    </div>
                    <p>{{ $record->correspondent }}</p>
                    <div>
                        <flux:badge size="sm" :color="match ($record->status) { 'processed', 'delivered' => 'green', 'returned' => 'red', 'processing' => 'amber', default => 'blue' }">
                            {{ App\Models\Correspondence::STATUSES[$record->direction][$record->status] }}
                        </flux:badge>
                    </div>
                    <div class="flex gap-2 lg:justify-end">
                        <flux:button size="sm" wire:click="openForm({{ $record->id }}, true)">Consulter</flux:button>
                        <flux:button size="sm" icon="pencil-square" aria-label="Modifier le courrier {{ $record->reference }}" wire:click="openForm({{ $record->id }})" />
                    </div>
                </li>
            @empty
                <li class="p-10 text-center">
                    <flux:icon.inbox class="mx-auto mb-3 size-9 text-zinc-400" />
                    <flux:heading>{{ $search !== '' || $direction || $status ? 'Aucun courrier ne correspond à ces critères.' : 'Aucun courrier enregistré' }}</flux:heading>
                </li>
            @endforelse
        </ul>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <flux:text>{{ $this->records->total() }} {{ $this->records->total() > 1 ? 'courriers' : 'courrier' }}</flux:text>
        @if ($this->records->hasPages())
            <div class="flex items-center gap-3">
                <flux:button size="sm" wire:click="previousPage" :disabled="$this->records->onFirstPage()">Précédent</flux:button>
                <flux:text>{{ $this->records->currentPage() }} / {{ $this->records->lastPage() }}</flux:text>
                <flux:button size="sm" wire:click="nextPage" :disabled="! $this->records->hasMorePages()">Suivant</flux:button>
            </div>
        @endif
    </div>

    <flux:modal name="mail-record" wire:model="showForm" class="w-full md:max-w-2xl">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $readOnly ? 'Fiche du courrier' : ($recordId ? 'Modifier le courrier' : 'Nouveau courrier') }}</flux:heading>
            <flux:error name="conflict" />
            <fieldset @disabled($readOnly) class="grid gap-4 sm:grid-cols-2">
                <flux:select label="Sens du courrier" wire:model.live="form.direction" required>
                    @foreach (App\Models\Correspondence::DIRECTIONS as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </flux:select>
                <flux:input label="Référence du registre" wire:model="form.reference" maxlength="100" required />
                <flux:input type="date" :label="$form['direction'] === 'incoming' ? 'Date de réception' : 'Date d’envoi'" wire:model="form.mail_date" required />
                <flux:select label="Statut du courrier" wire:key="status-{{ $form['direction'] }}" wire:model="form.status" required>
                    @foreach ($this->formStatuses as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </flux:select>
                <flux:input :label="$form['direction'] === 'incoming' ? 'Expéditeur' : 'Destinataire'" wire:model="form.correspondent" maxlength="255" required />
                <flux:input label="Service concerné" wire:model="form.department" maxlength="150" />
                <div class="sm:col-span-2">
                    <flux:input label="Objet" wire:model="form.subject" maxlength="255" required />
                </div>
                <div class="sm:col-span-2">
                    <flux:textarea label="Observations" wire:model="form.notes" maxlength="3000" rows="3" />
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
