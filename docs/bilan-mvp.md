# Gestion Interne DRJS — Haute Matsiatra

## Bilan du 15 décembre 2026

Les dix parcours sont implémentés. Le tableau sert de feuille de recette. Les essais avec les agents de la DRJS restent à réaliser sur des données fictives, avec un compte par rôle.

| Cas | Parcours à vérifier | Tests dans tests/Feature |
| --- | --- | --- |
| CU01 | Connexion, déconnexion, changement du mot de passe et refus d’un compte désactivé | Auth, Settings, UserManagementTest |
| CU02 | Créer un compte, modifier son rôle, contrôler les menus et les accès directs, désactiver et réactiver le compte | UserManagementTest, RoleTest |
| CU03 | Ajouter un agent, corriger sa fiche et le retrouver par service et statut | StaffTest |
| CU04 | Enregistrer les deux sens de courrier, changer le statut et rechercher la référence | CorrespondenceTest |
| CU05 | Importer un document, le classer, le consulter, le télécharger, l’archiver et le restaurer | DocumentTest |
| CU06 | Ajouter un club et une association, puis modifier et filtrer les fiches | SportsOrganizationTest |
| CU07 | Enregistrer une compétition, modifier ses participants et vérifier son historique | SportsActivityTest |
| CU08 | Créer un programme, renseigner ses objectifs, son responsable et suivre son avancement | YouthProgramTest |
| CU09 | Inscrire un bénéficiaire dans deux programmes et contrôler les doublons | BeneficiaryTest |
| CU10 | Comparer les indicateurs et le PDF pour une même période, y compris le dernier jour | ActivityReportTest |

Les permissions sont prédéfinies dans app/Enums/Role.php. L’administrateur attribue le rôle au compte. Faire valider cette matrice par la direction. La modification de chaque permission séparément demanderait une évolution.

## Avant la mise en service

1. Préparer un environnement MySQL de recette distinct. Tester les cinq rôles, sur ordinateur et téléphone, avec les pièces jointes et des volumes représentatifs. Mesurer le temps de réponse à froid et en utilisation normale.
2. Planifier la sauvegarde de MySQL et des documents privés. Conserver la clé de chiffrement séparément. Tester une restauration isolée et contrôler les pièces jointes et les accès.
3. Préparer le serveur, HTTPS, les droits sur les fichiers et la messagerie de réinitialisation. Désactiver le débogage en production. Vérifier qu’aucune donnée personnelle ne figure dans les fichiers partagés.
4. Versionner les sources en excluant les secrets, les documents, les rapports générés et les profils de navigateur. Compléter les modèles UML et Merise, le rapport de tests, le guide utilisateur, la documentation technique et le rapport de stage.

La validation finale appartient à la DRJS. Le périmètre du MVP exclut notamment la paie, Excel, les notifications automatiques et l’application mobile native.

## Vérifications automatisées

Le 15 décembre 2026, PHPUnit a exécuté la suite sur SQLite en mémoire. Sur 67 tests, 65 ont réussi et deux tests d’inscription publique ont été ignorés car cette fonction est désactivée. Les 672 assertions sont passées. La compilation de production a réussi. La page de connexion a été contrôlée dans un navigateur à 390 × 844 pixels.
