<?php

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Utilisateurs')] class extends Component {
    use PasswordValidationRules, ProfileValidationRules, WithPagination;

    public string $search = '';
    public string $roleFilter = '';
    public string $status = '';
    public bool $showForm = false;

    #[Locked]
    public ?int $editingId = null;

    public string $name = '';
    public string $email = '';
    public string $role = '';
    public string $password = '';
    public string $password_confirmation = '';

    public function boot(): void
    {
        Gate::authorize('users.manage');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'roleFilter', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'roleFilter', 'status');
        $this->resetPage();
    }

    #[Computed]
    public function users()
    {
        $query = User::query();
        $term = trim($this->search);
        if ($term !== '') {
            $query->where(function ($query) use ($term) {
                $query->whereLike('name', "%{$term}%")->orWhereLike('email', "%{$term}%");
            });
        }
        if ($this->roleFilter !== '') {
            $query->where('role', $this->roleFilter);
        }
        if ($this->status !== '') {
            $query->where('is_active', $this->status === 'active');
        }

        return $query->orderBy('name')->orderBy('id')->paginate(10);
    }

    public function closeForm(): void
    {
        $this->reset('showForm', 'editingId', 'name', 'email', 'role', 'password', 'password_confirmation');
        $this->resetValidation();
    }

    public function openForm(?int $id = null): void
    {
        $this->closeForm();
        if ($id !== null) {
            $user = User::findOrFail($id);
            $this->editingId = $user->id;
            $this->name = $user->name;
            $this->email = $user->email;
            $this->role = $user->role?->value ?? '';
        }
        $this->showForm = true;
    }

    public function save(): void
    {
        Gate::authorize('roles.manage');
        $creating = $this->editingId === null;
        $this->name = trim($this->name);
        $this->email = Str::lower(trim($this->email));
        $rules = $this->profileRules($this->editingId);
        $rules['role'] = ['required', Rule::enum(Role::class)];
        if ($creating) {
            $rules['password'] = $this->passwordRules();
        }

        $this->validate($rules, [
            'required' => 'Ce champ est obligatoire.',
            'email.email' => 'Saisissez une adresse e-mail valide.',
            'email.unique' => 'Cette adresse est déjà utilisée.',
            'role.enum' => 'Sélectionnez un rôle valide.',
            'password.confirmed' => 'Les mots de passe ne correspondent pas.',
            'password.min' => 'Utilisez au moins :min caractères.',
            'max' => 'Limitez ce champ à :max caractères.',
        ]);

        try {
            DB::transaction(function () use ($creating) {
                $user = $creating ? new User : User::lockForUpdate()->findOrFail($this->editingId);
                $role = Role::from($this->role);
                abort_if($user->is(auth()->user()) && $role !== $user->role, 403);

                $user->name = $this->name;
                $user->email = $this->email;
                $user->role = $role;
                if ($creating) {
                    $user->password = $this->password;
                }
                // L'administrateur valide l'adresse lors de la création ou de sa correction.
                if ($user->isDirty('email')) {
                    $user->email_verified_at = now();
                }
                $user->save();
            });
        } catch (UniqueConstraintViolationException) {
            $this->addError('email', 'Cette adresse est déjà utilisée.');

            return;
        }

        $this->closeForm();
        if ($creating) {
            $this->clearFilters();
        }
        session()->flash('notice', $creating ? 'Compte créé.' : 'Compte mis à jour.');
    }

    public function setActive(int $id, bool $active): void
    {
        Gate::authorize('users.change-status');
        abort_if($id === auth()->id(), 403);

        DB::transaction(function () use ($id, $active) {
            $user = User::lockForUpdate()->findOrFail($id);
            $user->is_active = $active;
            if (! $active) {
                $user->setRememberToken(null);
                if (config('session.driver') === 'database') {
                    DB::table(config('session.table'))->where('user_id', $id)->delete();
                }
            }
            $user->save();
        });

        $this->resetPage();
        session()->flash('notice', $active ? 'Compte réactivé.' : 'Compte désactivé.');
    }
}; ?>

<section class="mx-auto w-full max-w-6xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <flux:heading size="xl" level="1">Utilisateurs</flux:heading>
        <flux:button variant="primary" icon="user-plus" wire:click="openForm">Ajouter un utilisateur</flux:button>
    </div>
    @if (session('notice'))
        <p role="status" class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{{ session('notice') }}</p>
    @endif
    <div class="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-[2fr_1.4fr_1fr_auto]">
        <flux:input label="Rechercher" icon="magnifying-glass" placeholder="Nom ou adresse e-mail" wire:model.live.debounce.300ms="search" />
        <flux:select label="Rôle" wire:model.live="roleFilter">
            <option value="">Tous les rôles</option>
            @foreach (App\Enums\Role::cases() as $option)
                <option value="{{ $option->value }}">{{ $option->label() }}</option>
            @endforeach
        </flux:select>
        <flux:select label="Statut" wire:model.live="status">
            <option value="">Tous les statuts</option>
            <option value="active">Actif</option>
            <option value="inactive">Désactivé</option>
        </flux:select>
        <flux:button variant="ghost" wire:click="clearFilters">Réinitialiser</flux:button>
    </div>
    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <div class="hidden grid-cols-[2fr_1.5fr_1fr_14rem] gap-4 bg-zinc-50 px-5 py-3 text-sm font-medium text-zinc-600 lg:grid dark:bg-zinc-900 dark:text-zinc-300">
            <span>Utilisateur</span><span>Rôle</span><span>Statut</span><span class="text-right">Actions</span>
        </div>
        <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @forelse ($this->users as $account)
                <li wire:key="user-{{ $account->id }}" class="grid items-center gap-3 px-5 py-5 text-sm lg:grid-cols-[2fr_1.5fr_1fr_14rem] lg:gap-4">
                    <div class="flex min-w-0 items-center gap-3">
                        <flux:avatar :initials="$account->initials()" />
                        <div class="min-w-0 wrap-anywhere">
                            <p class="font-medium">{{ $account->name }} @if ($account->is(auth()->user())) (vous) @endif</p>
                            <flux:text>{{ $account->email }}</flux:text>
                        </div>
                    </div>
                    <span>{{ $account->role?->label() ?? 'Sans rôle' }}</span>
                    <div><flux:badge size="sm" :color="$account->is_active ? 'green' : 'zinc'">{{ $account->is_active ? 'Actif' : 'Désactivé' }}</flux:badge></div>
                    <div class="flex flex-wrap gap-2 lg:justify-end">
                        <flux:button size="sm" icon="pencil-square" wire:click="openForm({{ $account->id }})">Modifier</flux:button>
                        @unless ($account->is(auth()->user()))
                            @if ($account->is_active)
                                <flux:button size="sm" wire:confirm="Désactiver ce compte et fermer ses sessions ?" wire:click="setActive({{ $account->id }}, false)">Désactiver</flux:button>
                            @else
                                <flux:button size="sm" wire:click="setActive({{ $account->id }}, true)">Réactiver</flux:button>
                            @endif
                        @endunless
                    </div>
                </li>
            @empty
                <li class="p-8 text-center text-sm">Aucun utilisateur ne correspond à ces critères.</li>
            @endforelse
        </ul>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <flux:text>{{ $this->users->total() }} {{ $this->users->total() > 1 ? 'comptes' : 'compte' }}</flux:text>
        @if ($this->users->hasPages())
            <div class="flex items-center gap-3">
                <flux:button size="sm" wire:click="previousPage" :disabled="$this->users->onFirstPage()">Précédent</flux:button>
                <flux:text>{{ $this->users->currentPage() }} / {{ $this->users->lastPage() }}</flux:text>
                <flux:button size="sm" wire:click="nextPage" :disabled="! $this->users->hasMorePages()">Suivant</flux:button>
            </div>
        @endif
    </div>

    <flux:modal name="user-form" wire:model="showForm" @close="closeForm" class="w-full md:max-w-lg">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $editingId ? 'Modifier le compte' : 'Ajouter un utilisateur' }}</flux:heading>
            <flux:input label="Nom complet" wire:model="name" maxlength="255" required />
            <flux:input label="Adresse e-mail" type="email" wire:model="email" maxlength="255" required />
            <flux:select label="Rôle" wire:model="role" :disabled="$editingId === auth()->id()" required>
                <option value="">Choisir un rôle</option>
                @foreach (App\Enums\Role::cases() as $option)
                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                @endforeach
            </flux:select>
            @if (! $editingId)
                <flux:input label="Mot de passe initial" type="password" wire:model="password" autocomplete="new-password" required viewable />
                <flux:input label="Confirmer le mot de passe" type="password" wire:model="password_confirmation" autocomplete="new-password" required viewable />
            @endif
            <div class="flex justify-end gap-3">
                <flux:button type="button" wire:click="closeForm">Annuler</flux:button>
                <flux:button type="submit" variant="primary">{{ $editingId ? 'Enregistrer' : 'Créer le compte' }}</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
