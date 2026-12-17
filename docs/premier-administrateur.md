# Premier administrateur de Gestion Interne DRJS

Sur le nouveau PC, démarrez MySQL et vérifiez que le fichier `.env` pointe vers la base prévue pour cette installation. Ouvrez le terminal de Laragon ou de VS Code à la racine du projet, dans le dossier qui contient `artisan`.

Après installation des dépendances et configuration de la clé de l’application, exécutez ces commandes dans l’ordre.

```shell
php artisan migrate
php artisan drjs:create-admin
```

1. Saisissez le nom complet de l’administrateur.
2. Saisissez une adresse e-mail valide et unique. Elle servira d’identifiant et sera considérée comme vérifiée dès la création.
3. Choisissez un mot de passe unique. En production, prévoyez au moins 12 caractères avec majuscules, minuscules, chiffres et symboles.
4. Saisissez le même mot de passe une seconde fois. Les deux saisies sont masquées.

En cas d’erreur de validation, relancez la commande. Aucun compte partiel n’est enregistré. Si un administrateur existe déjà, même désactivé, la commande s’arrête sans le modifier.

Une fois le compte créé, lancez `php artisan serve` et ouvrez [la page de connexion](http://127.0.0.1:8000/login). Les comptes supplémentaires se créent depuis le menu **Utilisateurs**. Aucune restauration SQL ni exécution de `db:seed` n’est nécessaire pour une installation vide.
