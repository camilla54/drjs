<?php

namespace App\Console\Commands;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateAdmin extends Command
{
    use PasswordValidationRules, ProfileValidationRules;

    protected $signature = 'drjs:create-admin';

    protected $description = 'Créer le premier compte administrateur de Gestion Interne DRJS';

    private const EXISTS = 'Un administrateur existe déjà. Aucun compte modifié.';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Lancez cette commande dans un terminal interactif.');

            return self::FAILURE;
        }

        if (! Schema::hasColumns('users', ['role', 'is_active', 'email_verified_at'])) {
            $this->error('Exécutez php artisan migrate avant de créer le premier administrateur.');

            return self::FAILURE;
        }

        $admins = User::where('role', Role::Administrator->value);
        if ($admins->exists()) {
            $this->error(self::EXISTS);

            return self::FAILURE;
        }

        $profile = Validator::make([
            'name' => trim((string) $this->ask('Nom complet')),
            'email' => Str::lower(trim((string) $this->ask('Adresse e-mail'))),
        ], $this->profileRules(), [
            'name.required' => 'Le nom est obligatoire.',
            'email.required' => 'L’adresse e-mail est obligatoire.',
            'email.email' => 'Saisissez une adresse e-mail valide.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée.',
            'max' => 'Limitez chaque champ à :max caractères.',
        ]);

        if ($profile->fails()) {
            $this->error($profile->errors()->first());

            return self::FAILURE;
        }

        $password = $this->secret('Mot de passe', false);
        $confirmation = $this->secret('Confirmez le mot de passe', false);
        $validation = Validator::make([
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], ['password' => $this->passwordRules()], [
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.confirmed' => 'Les mots de passe ne correspondent pas.',
            'password.min' => 'Utilisez au moins :min caractères.',
        ]);

        if ($validation->fails()) {
            $this->error($validation->errors()->first());

            return self::FAILURE;
        }

        $user = new User($profile->validated());
        $user->role = Role::Administrator;
        $user->is_active = true;
        $user->email_verified_at = now();
        $user->password = $password;

        try {
            $created = DB::transaction(function () use ($admins, $user) {
                if ($admins->lockForUpdate()->first()) {
                    return false;
                }

                return $user->save();
            }, 3);
        } catch (UniqueConstraintViolationException) {
            $this->error('Cette adresse e-mail est déjà utilisée.');

            return self::FAILURE;
        }

        if (! $created) {
            $this->error(self::EXISTS);

            return self::FAILURE;
        }

        $this->info('Compte administrateur créé. Vous pouvez vous connecter.');

        return self::SUCCESS;
    }
}
