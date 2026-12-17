<x-layouts::app title="Accueil">
    @php
        $links = [
            ['users.manage','users.index','users','Utilisateurs','Créer et modifier les comptes, activer ou désactiver un accès.'],
            ['roles.manage','roles.index','shield-check','Rôles et permissions','Consulter les droits associés aux cinq rôles de la DRJS.'],
            ['staff.manage','staff.index','identification','Personnel','Retrouver un agent et mettre à jour son dossier.'],
            ['mail.manage','mail.index','envelope','Courriers','Enregistrer les entrées et les sorties, suivre leur traitement.'],
            ['documents.manage','documents.index','folder','Documents','Importer, classer et archiver les pièces administratives.'],
            ['clubs.manage','clubs.index','trophy','Clubs et associations','Consulter les structures sportives et leurs disciplines.'],
            ['activities.manage','activities.index','calendar-days','Activités sportives','Organiser les activités et suivre les compétitions.'],
            ['programs.manage','programs.index','clipboard-document-list','Programmes de jeunesse','Planifier les programmes et suivre leur avancement.'],
            ['beneficiaries.manage','beneficiaries.index','user-group','Bénéficiaires','Consulter les dossiers et gérer les inscriptions.'],
        ];
    @endphp
    <section class="desk">
        <div class="desk-banner">
            <x-office-photo />
            <h1>Bonjour, {{ auth()->user()->name }}</h1>
            <p>{{ auth()->user()->role?->label() ?? 'Contactez l’administrateur pour obtenir un rôle.' }}</p>
        </div>
        @if(auth()->user()->role)
            <h2>Mes services</h2>
            <div class="shortcuts grid-flow-dense">
                @foreach($links as [$ability,$destination,$icon,$label,$summary])
                    @can($ability)
                        <a href="{{ route($destination) }}" wire:navigate>
                            <div><flux:icon :name="$icon" /><flux:icon.arrow-up-right /></div>
                            <h3>{{ $label }}</h3><p>{{ $summary }}</p>
                        </a>
                    @endcan
                @endforeach
            </div>
        @endif
    </section>
</x-layouts::app>
