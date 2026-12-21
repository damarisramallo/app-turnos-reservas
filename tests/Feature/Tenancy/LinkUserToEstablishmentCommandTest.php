<?php

use App\Enums\ActiveStatus;
use App\Enums\UserStatus;
use App\Models\Establishment;
use App\Models\EstablishmentUser;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

it('creates an active link between an active user and an active establishment', function () {
    $establishment = Establishment::factory()->create();
    $user = User::factory()->create();

    $this->artisan('establishment:link-user', [
        'establishment-uuid' => $establishment->uuid,
        'email' => $user->email,
    ])
        ->expectsOutputToContain('Vínculo activo creado')
        ->assertExitCode(0);

    $link = EstablishmentUser::sole();

    expect($link->establishment_id)->toBe($establishment->id)
        ->and($link->user_id)->toBe($user->id)
        ->and($link->status)->toBe(ActiveStatus::Active);
});

it('rejects a nonexistent establishment', function () {
    $user = User::factory()->create();

    $this->artisan('establishment:link-user', [
        'establishment-uuid' => '00000000-0000-0000-0000-000000000000',
        'email' => $user->email,
    ])
        ->expectsOutputToContain('El establecimiento no existe')
        ->assertExitCode(2);

    expect(EstablishmentUser::count())->toBe(0);
});

it('rejects an inactive establishment', function () {
    $establishment = Establishment::factory()->create([
        'status' => ActiveStatus::Inactive,
    ]);
    $user = User::factory()->create();

    $this->artisan('establishment:link-user', [
        'establishment-uuid' => $establishment->uuid,
        'email' => $user->email,
    ])
        ->expectsOutputToContain('El establecimiento está desactivado')
        ->assertExitCode(2);

    expect(EstablishmentUser::count())->toBe(0);
});

it('rejects a nonexistent user', function () {
    $establishment = Establishment::factory()->create();

    $this->artisan('establishment:link-user', [
        'establishment-uuid' => $establishment->uuid,
        'email' => 'missing@example.com',
    ])
        ->expectsOutputToContain('El usuario no existe')
        ->assertExitCode(2);

    expect(EstablishmentUser::count())->toBe(0);
});

it('rejects users that are not enabled', function (UserStatus $status) {
    $establishment = Establishment::factory()->create();
    $user = User::factory()->create(['status' => $status]);

    $this->artisan('establishment:link-user', [
        'establishment-uuid' => $establishment->uuid,
        'email' => $user->email,
    ])
        ->expectsOutputToContain('El usuario no está habilitado')
        ->assertExitCode(2);

    expect(EstablishmentUser::count())->toBe(0);
})->with([
    'suspended' => UserStatus::Suspended,
    'blocked' => UserStatus::Blocked,
    'pending deletion' => UserStatus::PendingDeletion,
]);

it('rejects a duplicate pair whether the existing link is active or inactive', function (bool $inactive) {
    $establishment = Establishment::factory()->create();
    $user = User::factory()->create();
    $factory = EstablishmentUser::factory()->for($establishment)->for($user);

    $inactive ? $factory->inactive()->create() : $factory->create();

    $this->artisan('establishment:link-user', [
        'establishment-uuid' => $establishment->uuid,
        'email' => $user->email,
    ])
        ->expectsOutputToContain('El usuario ya tiene un vínculo con el establecimiento')
        ->assertExitCode(2);

    expect(EstablishmentUser::count())->toBe(1);
})->with([
    'active' => false,
    'inactive' => true,
]);

it('allows the same user to have active links in different establishments', function () {
    $firstEstablishment = Establishment::factory()->create();
    $secondEstablishment = Establishment::factory()->create();
    $user = User::factory()->create();

    $firstExitCode = Artisan::call('establishment:link-user', [
        'establishment-uuid' => $firstEstablishment->uuid,
        'email' => $user->email,
    ]);

    $secondExitCode = Artisan::call('establishment:link-user', [
        'establishment-uuid' => $secondEstablishment->uuid,
        'email' => $user->email,
    ]);

    expect($firstExitCode)->toBe(0)
        ->and($secondExitCode)->toBe(0)
        ->and(EstablishmentUser::count())->toBe(2)
        ->and(EstablishmentUser::where('user_id', $user->id)->where('status', ActiveStatus::Active)->count())->toBe(2);
});

it('does not accept internal identifiers as command input', function () {
    $definition = Artisan::all()['establishment:link-user']->getDefinition();

    expect($definition->hasArgument('user-id'))->toBeFalse()
        ->and($definition->hasArgument('establishment-id'))->toBeFalse()
        ->and($definition->hasOption('user-id'))->toBeFalse()
        ->and($definition->hasOption('establishment-id'))->toBeFalse()
        ->and($definition->hasOption('status'))->toBeFalse();
});
