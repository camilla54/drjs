<?php

namespace App\Enums;

enum Role: string
{
    case Administrator = 'administrateur';
    case Director = 'directeur_regional';
    case AdministrativeAgent = 'agent_administratif';
    case SportsManager = 'responsable_sports';
    case YouthManager = 'responsable_jeunesse';

    public function label(): string
    {
        return match ($this) {
            self::Administrator => 'Administrateur',
            self::Director => 'Directeur régional',
            self::AdministrativeAgent => 'Agent administratif',
            self::SportsManager => 'Responsable des sports',
            self::YouthManager => 'Responsable de la jeunesse',
        };
    }

    /** @return array<string, string> */
    public function permissions(): array
    {
        return match ($this) {
            self::Administrator => [
                'users.manage' => 'Consulter, créer et modifier les comptes',
                'users.change-status' => 'Activer et désactiver les comptes',
                'roles.manage' => 'Consulter et attribuer les rôles et permissions',
            ],
            self::Director => [
                'statistics.view' => 'Consulter et filtrer les statistiques par période',
                'reports.view' => 'Consulter les rapports',
                'reports.export' => 'Générer et exporter les rapports PDF',
            ],
            self::AdministrativeAgent => [
                'staff.manage' => 'Enregistrer, rechercher et modifier les dossiers du personnel',
                'mail.manage' => 'Enregistrer, consulter et suivre les courriers entrants et sortants',
                'documents.manage' => 'Importer, classer, consulter et télécharger les documents',
                'documents.archive' => 'Archiver les documents',
            ],
            self::SportsManager => [
                'clubs.manage' => 'Enregistrer, rechercher et modifier les clubs et associations',
                'activities.manage' => 'Organiser et suivre les activités et compétitions sportives',
                'activities.history' => 'Consulter l’historique des activités',
            ],
            self::YouthManager => [
                'programs.manage' => 'Créer, modifier et suivre les programmes de jeunesse',
                'beneficiaries.manage' => 'Enregistrer, rechercher et modifier les bénéficiaires',
                'programs.enroll' => 'Associer les bénéficiaires aux programmes',
            ],
        };
    }
}
