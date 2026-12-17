<?php

use App\Models\Document;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Documents')] class extends Component {
    use WithPagination;

    public string $search = '';
    public string $category = '';
    public string $scope = 'active';
    public bool $showForm = false;
    public string $title = '';
    public string $classification = '';

    #[Locked]
    public ?int $documentId = null;

    public function boot(): void
    {
        Gate::authorize('documents.manage');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'category', 'scope'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'category', 'scope');
        $this->resetPage();
    }

    #[Computed]
    public function categories()
    {
        return Document::categories();
    }

    #[Computed]
    public function documents()
    {
        $query = Document::query();
        if ($this->scope === 'archived') {
            $query->whereNotNull('archived_at');
        } elseif ($this->scope !== 'all') {
            $query->whereNull('archived_at');
        }
        if ($this->category !== '') {
            $query->where('category', $this->category);
        }
        $term = trim($this->search);
        if ($term !== '') {
            $query->where(function ($query) use ($term) {
                $query->whereLike('title', "%{$term}%")->orWhereLike('original_name', "%{$term}%");
            });
        }

        return $query->latest('id')->paginate(10);
    }

    public function edit(int $id): void
    {
        $document = Document::findOrFail($id);
        $this->resetValidation();
        $this->documentId = $document->id;
        $this->title = $document->title;
        $this->classification = $document->category;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->title = trim($this->title);
        $this->classification = Str::squish($this->classification);
        $this->validate([
            'title' => ['required', 'max:255'],
            'classification' => ['required', 'max:100'],
        ], [
            'required' => 'Ce champ est obligatoire.',
            'max' => 'Limitez ce champ à :max caractères.',
        ]);

        Document::findOrFail($this->documentId)->update([
            'title' => $this->title,
            'category' => $this->classification,
        ]);

        $this->reset('showForm', 'documentId', 'category', 'search');
        $this->resetPage();
        session()->flash('notice', 'Classement mis à jour.');
    }

    public function setArchived(int $id, bool $archived): void
    {
        Gate::authorize('documents.archive');
        $query = Document::whereKey($id);
        if ($archived) {
            $query->whereNull('archived_at')->update(['archived_at' => now()]);
        } else {
            $query->whereNotNull('archived_at')->update(['archived_at' => null]);
        }

        $this->resetPage();
        session()->flash('notice', $archived ? 'Document archivé.' : 'Document restauré.');
    }
}; ?>

<section class="mx-auto w-full max-w-6xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <flux:heading size="xl" level="1">Documents</flux:heading>
        <flux:button variant="primary" icon="arrow-up-tray" :href="route('documents.create')" wire:navigate>Importer un document</flux:button>
    </div>
    @if (session('notice'))
        <p role="status" class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{{ session('notice') }}</p>
    @endif
    <div class="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-[2fr_1.5fr_1fr_auto]">
        <flux:input label="Rechercher" icon="magnifying-glass" placeholder="Titre ou nom du fichier" wire:model.live.debounce.300ms="search" />
        <flux:select label="Catégorie" wire:model.live="category">
            <option value="">Toutes les catégories</option>
            @foreach ($this->categories as $label)
                <option value="{{ $label }}">{{ $label }}</option>
            @endforeach
        </flux:select>
        <flux:select label="Statut" wire:model.live="scope">
            <option value="active">Actifs</option>
            <option value="archived">Archivés</option>
            <option value="all">Tous</option>
        </flux:select>
        <flux:button variant="ghost" wire:click="clearFilters">Réinitialiser</flux:button>
    </div>

    <ul class="divide-y divide-zinc-200 rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
        @forelse ($this->documents as $document)
            <li wire:key="document-{{ $document->id }}" class="flex flex-wrap items-center gap-4 p-5">
                <div class="min-w-0 flex-1 basis-64 space-y-1 wrap-anywhere">
                    <div class="flex flex-wrap items-center gap-2">
                        <flux:heading>{{ $document->title }}</flux:heading>
                        <flux:badge size="sm" color="blue">{{ $document->category }}</flux:badge>
                    </div>
                    <flux:text>{{ $document->original_name }} · {{ Illuminate\Support\Number::fileSize($document->size, 1) }}</flux:text>
                    <flux:text size="sm">
                        Importé le {{ $document->created_at->timezone('Indian/Antananarivo')->format('d/m/Y') }}
                        @if ($document->archived_at)
                            · Archivé le {{ $document->archived_at->timezone('Indian/Antananarivo')->format('d/m/Y') }}
                        @endif
                    </flux:text>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($document->canPreview())
                        <flux:button size="sm" :href="route('documents.preview', $document)" target="_blank" rel="noopener">Consulter</flux:button>
                    @endif
                    <flux:button size="sm" icon="arrow-down-tray" :href="route('documents.download', $document)">Télécharger</flux:button>
                    <flux:button size="sm" wire:click="edit({{ $document->id }})">Classer</flux:button>
                    @can('documents.archive')
                        @if ($document->archived_at)
                            <flux:button size="sm" wire:click="setArchived({{ $document->id }}, false)">Restaurer</flux:button>
                        @else
                            <flux:button size="sm" wire:confirm="Déplacer ce document dans les archives ?" wire:click="setArchived({{ $document->id }}, true)">Archiver</flux:button>
                        @endif
                    @endcan
                </div>
            </li>
        @empty
            <li class="p-10 text-center">
                <flux:icon.folder class="mx-auto mb-3 size-9 text-zinc-400" />
                <flux:heading>{{ $search !== '' || $category !== '' ? 'Aucun document ne correspond à ces critères.' : ($scope === 'archived' ? 'Aucun document archivé' : 'Aucun document à afficher') }}</flux:heading>
            </li>
        @endforelse
    </ul>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <flux:text>{{ $this->documents->total() }} {{ $this->documents->total() > 1 ? 'documents' : 'document' }}</flux:text>
        @if ($this->documents->hasPages())
            <div class="flex items-center gap-3">
                <flux:button size="sm" wire:click="previousPage" :disabled="$this->documents->onFirstPage()">Précédent</flux:button>
                <flux:text>{{ $this->documents->currentPage() }} / {{ $this->documents->lastPage() }}</flux:text>
                <flux:button size="sm" wire:click="nextPage" :disabled="! $this->documents->hasMorePages()">Suivant</flux:button>
            </div>
        @endif
    </div>

    <flux:modal name="classify-document" wire:model="showForm" class="w-full md:max-w-lg">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">Classer le document</flux:heading>
            <flux:input label="Titre du document" wire:model="title" maxlength="255" required />
            <flux:input label="Catégorie" wire:model="classification" list="document-categories" maxlength="100" required />
            <datalist id="document-categories">
                @foreach ($this->categories as $label)
                    <option value="{{ $label }}"></option>
                @endforeach
            </datalist>
            <div class="flex justify-end gap-3">
                <flux:button type="button" wire:click="$set('showForm', false)">Annuler</flux:button>
                <flux:button type="submit" variant="primary">Enregistrer</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
