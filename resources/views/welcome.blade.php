<!DOCTYPE html>
<html lang="fr">
<head>
    @include('partials.head', ['title' => 'Accueil'])
</head>
<body class="portal">
@php
    $access = auth()->check() ? route('dashboard') : route('login');
    $action = auth()->check() ? 'Accéder à mon espace' : 'Se connecter';
@endphp
<header class="mast">
    <a href="{{ route('home') }}" class="signature" wire:navigate>
        <x-app-logo-icon />
        <span>DRJS <small>Haute Matsiatra</small></span>
    </a>
    <nav aria-label="Navigation principale">
        <a href="#services" class="hidden sm:inline">Services</a>
        <a class="action" href="{{ $access }}" wire:navigate>{{ $action }} <flux:icon.arrow-up-right /></a>
    </nav>
</header>
<main class="w-full overflow-x-hidden">
    <section class="landscape">
        <x-office-photo />
        <div class="intro">
            <p>Direction régionale de la jeunesse et des sports</p>
            <h1 class="max-w-5xl">Gestion interne DRJS<br><em>Haute Matsiatra</em></h1>
            <div class="actions">
                <a class="action" href="{{ $access }}" wire:navigate>{{ $action }} <flux:icon.arrow-right /></a>
                <a class="action secondary" href="#services">Voir les services <flux:icon.arrow-down /></a>
            </div>
        </div>
    </section>
    <section id="services" class="directory">
        <h2>Les services <span class="inset-art"><img src="{{ asset('bureau-drjs-hm.jpeg') }}" alt=""></span> de la DRJS</h2>
        <div class="service-grid grid-flow-dense">
            @foreach ([
                ['Administration','folder','Retrouvez les dossiers du personnel, suivez les courriers et consultez les documents archivés.'],
                ['Sports','trophy','Consultez les clubs et associations, organisez les compétitions et suivez les activités sportives.'],
                ['Jeunesse','user-group','Suivez les programmes de jeunesse et les inscriptions des bénéficiaires.']
            ] as [$name,$icon,$description])
                <details name="services">
                    <summary><flux:icon :name="$icon" />{{ $name }} <flux:icon.plus /></summary>
                    <p>{{ $description }}</p>
                </details>
            @endforeach
        </div>
        <p class="reveal">@foreach(explode(' ', 'Chaque agent retrouve les dossiers et les outils de son service dans son espace personnel.') as $word)<span>{{ $word }}</span> @endforeach</p>
    </section>
    <div class="ticker"><button type="button">Pause</button><div aria-hidden="true">@foreach(range(1,6) as $i)<span>Personnel · Courriers · Documents · Clubs · Activités · Programmes · Bénéficiaires ·&nbsp;</span>@endforeach</div></div>
</main>
<footer class="end"><span>DRJS Haute Matsiatra</span><a class="action" href="{{ $access }}" wire:navigate>{{ $action }} <flux:icon.arrow-right /></a></footer>
@fluxScripts
</body>
</html>
