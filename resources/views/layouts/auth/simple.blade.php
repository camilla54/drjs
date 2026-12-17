<!DOCTYPE html>
<html lang="fr">
    <head>@include('partials.head')</head>
    <body class="access">
        <main class="access-grid">
            <aside class="panorama">
            <x-office-photo />
                <a href="{{ route('home') }}" class="signature" wire:navigate>
                    <x-app-logo-icon />
                    <span>DRJS <small>Haute Matsiatra</small></span>
                </a>
                <div class="access-title">
                    <p>Direction régionale de la jeunesse et des sports</p>
                    <div>Gestion interne<br><em>DRJS</em></div>
                </div>
                <span class="location"><flux:icon.map-pin /> Haute Matsiatra, Madagascar</span>
            </aside>
            <div class="form-side">
                <nav><a href="{{ route('home') }}" wire:navigate><flux:icon.arrow-left /> Accueil</a></nav>
                <div class="auth-form">{{ $slot }}</div>
                <footer><flux:icon.lock-closed /> Accès réservé au personnel de la DRJS</footer>
            </div>
        </main>
        @persist('toast')
            <flux:toast.group><flux:toast /></flux:toast.group>
        @endpersist
        @fluxScripts
    </body>
</html>
