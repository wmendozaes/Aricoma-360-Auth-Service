<?php

use App\Models\AuthInstallation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(LazilyRefreshDatabase::class);

it('creates the initial super administrator with a hashed password and cannot be repeated', function (): void {
    $password = 'AriComa!Secure2026Initial';

    $this->artisan('auth:initialize')
        ->expectsQuestion('Nombre del administrador', 'Admin inicial')
        ->expectsQuestion('Correo del administrador', 'admin@example.test')
        ->expectsQuestion('Contraseña inicial', $password)
        ->expectsQuestion('Confirme la contraseña', $password)
        ->assertSuccessful();

    $user = User::query()->where('email', 'admin@example.test')->firstOrFail();
    $role = Role::query()->where('code', 'SUPER_ADMIN')->firstOrFail();
    $installation = AuthInstallation::query()->findOrFail(1);

    expect(Hash::check($password, $user->password))->toBeTrue()
        ->and($user->roles()->whereKey($role->getKey())->firstOrFail()->pivot->scope_type)->toBe('global')
        ->and($installation->initialized_at)->not->toBeNull()
        ->and($installation->initial_admin_user_id)->toBe($user->getKey());

    $this->artisan('auth:initialize')->assertFailed();

    expect(User::query()->count())->toBe(1);
});

it('does not initialize when the password does not meet the strength policy', function (): void {
    $this->artisan('auth:initialize')
        ->expectsQuestion('Nombre del administrador', 'Admin inicial')
        ->expectsQuestion('Correo del administrador', 'admin@example.test')
        ->expectsQuestion('Contraseña inicial', 'weak')
        ->expectsQuestion('Confirme la contraseña', 'weak')
        ->assertFailed();

    expect(User::query()->exists())->toBeFalse()
        ->and(AuthInstallation::query()->findOrFail(1)->initialized_at)->toBeNull();
});
