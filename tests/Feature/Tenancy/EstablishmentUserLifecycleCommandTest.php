<?php

use App\Enums\ActiveStatus;
use App\Enums\UserStatus;
use App\Models\Establishment;
use App\Models\EstablishmentUser;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('deactivates an active link', function () {
    $establishment = Establishment::factory()->create();
    $user = User::factory()->create();
    $link = EstablishmentUser::factory()->for($establishment)->for($user)->create();

    $this->artisan('establishment:deactivate-link', [
        'establishment-uuid' => $establishment->uuid,
        'email' => $user->email,
    ])
        ->expectsOutputToContain('Vínculo desactivado')
        ->assertExitCode(0);

    expect($link->refresh()->status)->toBe(ActiveStatus::Inactive);
});

it('reactivates an inactive link with an active establishment and enabled user', function () {
    $establishment = Establishment::factory()->create();
    $user = User::factory()->create();
    $link = EstablishmentUser::factory()
        ->for($establishment)
        ->for($user)
        ->inactive()
        ->create();

    $this->artisan('establishment:reactivate-link', [
        'establishment-uuid' => $establishment->uuid,
        'email' => $user->email,
    ])
        ->expectsOutputToContain('Vínculo reactivado')
        ->assertExitCode(0);

    expect($link->refresh()->status)->toBe(ActiveStatus::Active);
});

it('rejects reactivating an inactive link when the establishment is inactive', function () {
    $establishment = Establishment::factory()->create([
        'status' => ActiveStatus::Inactive,
    ]);
    $user = User::factory()->create();
    $link = EstablishmentUser::factory()
        ->for($establishment)
        ->for($user)
        ->inactive()
        ->create();

    $this->artisan('establishment:reactivate-link', [
        'establishment-uuid' => $establishment->uuid,
        'email' => $user->email,
    ])
        ->expectsOutputToContain('El establecimiento está desactivado')
        ->assertExitCode(2);

    expect($link->refresh()->status)->toBe(ActiveStatus::Inactive);
});

it('rejects reactivating an inactive link when the user is not enabled', function (UserStatus $status) {
    $establishment = Establishment::factory()->create();
    $user = User::factory()->create(['status' => $status]);
    $link = EstablishmentUser::factory()
        ->for($establishment)
        ->for($user)
        ->inactive()
        ->create();

    $this->artisan('establishment:reactivate-link', [
        'establishment-uuid' => $establishment->uuid,
        'email' => $user->email,
    ])
        ->expectsOutputToContain('El usuario no está habilitado')
        ->assertExitCode(2);

    expect($link->refresh()->status)->toBe(ActiveStatus::Inactive);
})->with([
    'suspended' => UserStatus::Suspended,
    'blocked' => UserStatus::Blocked,
    'pending deletion' => UserStatus::PendingDeletion,
]);

it('reactivates an inactive link even when the user has other active links in other establishments', function () {
    $targetEstablishment = Establishment::factory()->create();
    $otherEstablishment = Establishment::factory()->create();
    $user = User::factory()->create();
    $targetLink = EstablishmentUser::factory()
        ->for($targetEstablishment)
        ->for($user)
        ->inactive()
        ->create();
    $otherLink = EstablishmentUser::factory()
        ->for($otherEstablishment)
        ->for($user)
        ->create();

    $this->artisan('establishment:reactivate-link', [
        'establishment-uuid' => $targetEstablishment->uuid,
        'email' => $user->email,
    ])->assertExitCode(0);

    expect($targetLink->refresh()->status)->toBe(ActiveStatus::Active)
        ->and($otherLink->refresh()->status)->toBe(ActiveStatus::Active)
        ->and(EstablishmentUser::count())->toBe(2);
});

it('returns success without changing updated_at when deactivating an already inactive link', function () {
    $establishment = Establishment::factory()->create();
    $user = User::factory()->create();
    $link = EstablishmentUser::factory()
        ->for($establishment)
        ->for($user)
        ->inactive()
        ->create();
    DB::table('establishment_user')->where('id', $link->id)->update([
        'updated_at' => now()->subDay(),
    ]);
    $link->refresh();
    $updatedAt = $link->updated_at;

    $this->artisan('establishment:deactivate-link', [
        'establishment-uuid' => $establishment->uuid,
        'email' => $user->email,
    ])
        ->expectsOutputToContain('sin cambios')
        ->assertExitCode(0);

    $link->refresh();

    expect($link->status)->toBe(ActiveStatus::Inactive)
        ->and($link->updated_at->equalTo($updatedAt))->toBeTrue()
        ->and(EstablishmentUser::count())->toBe(1);
});

it('returns success without changing updated_at when reactivating an already active link', function () {
    $establishment = Establishment::factory()->create();
    $user = User::factory()->create();
    $link = EstablishmentUser::factory()->for($establishment)->for($user)->create();
    DB::table('establishment_user')->where('id', $link->id)->update([
        'updated_at' => now()->subDay(),
    ]);
    $link->refresh();
    $updatedAt = $link->updated_at;

    $this->artisan('establishment:reactivate-link', [
        'establishment-uuid' => $establishment->uuid,
        'email' => $user->email,
    ])
        ->expectsOutputToContain('sin cambios')
        ->assertExitCode(0);

    $link->refresh();

    expect($link->status)->toBe(ActiveStatus::Active)
        ->and($link->updated_at->equalTo($updatedAt))->toBeTrue()
        ->and(EstablishmentUser::count())->toBe(1);
});

it('treats an already active link as a no-op before checking establishment or user status', function () {
    $establishment = Establishment::factory()->create([
        'status' => ActiveStatus::Inactive,
    ]);
    $user = User::factory()->create(['status' => UserStatus::Blocked]);
    $link = EstablishmentUser::factory()->for($establishment)->for($user)->create();

    $this->artisan('establishment:reactivate-link', [
        'establishment-uuid' => $establishment->uuid,
        'email' => $user->email,
    ])
        ->expectsOutputToContain('sin cambios')
        ->assertExitCode(0);

    expect($link->refresh()->status)->toBe(ActiveStatus::Active);
});
