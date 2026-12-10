<?php

namespace App\Console\Commands;

use App\Models\AuthInstallation;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AuthAccessSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

#[Signature('auth:initialize')]
#[Description('Crea la cuenta SUPER_ADMIN inicial en una instalación no inicializada.')]
class InitializeAuthService extends Command
{
    public function handle(AuthAccessSeeder $seeder): int
    {
        $installation = AuthInstallation::query()->find(1);

        if ($installation === null) {
            $this->error('No existe el registro de instalación. Ejecute las migraciones de Auth.');

            return self::FAILURE;
        }

        if ($installation->initialized_at !== null) {
            $this->error('Auth ya fue inicializado; esta operación solo se permite una vez.');

            return self::FAILURE;
        }

        if (! $this->input->isInteractive()) {
            $this->error('La inicialización requiere una terminal interactiva para proteger la contraseña.');

            return self::FAILURE;
        }

        $name = $this->ask('Nombre del administrador');
        $email = $this->ask('Correo del administrador');
        $password = $this->secret('Contraseña inicial');
        $passwordConfirmation = $this->secret('Confirme la contraseña');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => [
                'required',
                'string',
                Password::min(14)->letters()->mixedCase()->numbers()->symbols(),
                'confirmed',
            ],
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());
            $this->line('Use una contraseña de al menos 14 caracteres, con mayúsculas, minúsculas, números y símbolos.');

            return self::FAILURE;
        }

        $initialized = DB::transaction(function () use ($email, $name, $password, $seeder): bool {
            $installation = AuthInstallation::query()
                ->lockForUpdate()
                ->find(1);

            if ($installation === null) {
                throw new RuntimeException('Falta el registro singleton de instalación de Auth.');
            }

            if ($installation->initialized_at !== null) {
                return false;
            }

            $seeder->run();

            $role = Role::query()
                ->where('code', 'SUPER_ADMIN')
                ->where('is_active', true)
                ->first();

            if ($role === null) {
                throw new RuntimeException('El seeder no creó el rol SUPER_ADMIN activo.');
            }

            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ]);

            $user->roles()->attach($role, [
                'scope_type' => 'global',
                'scope_id' => 0,
            ]);

            $installation->initialized_at = now();
            $installation->initial_admin_user_id = $user->getKey();
            $installation->saveOrFail();

            return true;
        }, attempts: 3);

        if (! $initialized) {
            $this->error('Auth ya fue inicializado por otro proceso; no se creó otra cuenta.');

            return self::FAILURE;
        }

        $this->info('Auth inicializado correctamente. El administrador SUPER_ADMIN ya puede iniciar sesión.');

        return self::SUCCESS;
    }
}
