<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="workspace min-h-screen">
        <flux:sidebar sticky collapsible="mobile" class="rail">
            <flux:sidebar.header>
                <x-app-logo href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group heading="Mon espace" class="grid">
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ auth()->user()->can('statistics.view') ? 'Tableau de bord' : 'Accueil' }}
                    </flux:sidebar.item>
                    @can('clubs.manage')
                        <flux:sidebar.item icon="trophy" :href="route('clubs.index')" :current="request()->routeIs('clubs.index')" wire:navigate>
                            Clubs et associations
                        </flux:sidebar.item>
                    @endcan
                    @can('activities.manage')
                        <flux:sidebar.item icon="calendar-days" :href="route('activities.index')" :current="request()->routeIs('activities.index')" wire:navigate>
                            Activités sportives
                        </flux:sidebar.item>
                    @endcan
                    @can('programs.manage')
                        <flux:sidebar.item icon="clipboard-document-list" :href="route('programs.index')" :current="request()->routeIs('programs.index')" wire:navigate>
                            Programmes de jeunesse
                        </flux:sidebar.item>
                    @endcan
                    @can('beneficiaries.manage')
                        <flux:sidebar.item icon="user-group" :href="route('beneficiaries.index')" :current="request()->routeIs('beneficiaries.index')" wire:navigate>
                            Bénéficiaires
                        </flux:sidebar.item>
                    @endcan
                    @can('staff.manage')
                        <flux:sidebar.item icon="identification" :href="route('staff.index')" :current="request()->routeIs('staff.index')" wire:navigate>
                            Personnel
                        </flux:sidebar.item>
                    @endcan
                    @can('mail.manage')
                        <flux:sidebar.item icon="envelope" :href="route('mail.index')" :current="request()->routeIs('mail.index')" wire:navigate>
                            Courriers
                        </flux:sidebar.item>
                    @endcan
                    @can('documents.manage')
                        <flux:sidebar.item icon="folder" :href="route('documents.index')" :current="request()->routeIs('documents.*')" wire:navigate>
                            Documents
                        </flux:sidebar.item>
                    @endcan
                    @can('users.manage')
                        <flux:sidebar.item icon="users" :href="route('users.index')" :current="request()->routeIs('users.index')" wire:navigate>
                            Utilisateurs
                        </flux:sidebar.item>
                    @endcan
                    @can('roles.manage')
                        <flux:sidebar.item icon="shield-check" :href="route('roles.index')" :current="request()->routeIs('roles.index')" wire:navigate>
                            Rôles et permissions
                        </flux:sidebar.item>
                    @endcan
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />
            <flux:sidebar.nav>
                <flux:sidebar.item icon="cog-6-tooth" :href="route('profile.edit')" :current="request()->is('settings/*')" wire:navigate>Paramètres</flux:sidebar.item>
            </flux:sidebar.nav>

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <a href="{{ route('dashboard') }}" wire:navigate class="mx-auto text-sm font-semibold">{{ config('app.name') }}</a>
            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
