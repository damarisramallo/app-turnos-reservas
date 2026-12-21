<?php

use App\Enums\ActiveStatus;
use App\Models\Establishment;
use App\Models\EstablishmentUser;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Support\Facades\DB;

it('deactivates an active establishment', function () {
    $establishment = Establishment::factory()->create();

    $this->artisan('establishment:deactivate', [
        'uuid' => $establishment->uuid,
    ])
        ->expectsOutputToContain('Establecimiento desactivado')
        ->assertExitCode(0);

    expect($establishment->refresh()->status)->toBe(ActiveStatus::Inactive);
});

it('reactivates an inactive establishment', function () {
    $establishment = Establishment::factory()->create([
        'status' => ActiveStatus::Inactive,
    ]);

    $this->artisan('establishment:reactivate', [
        'uuid' => $establishment->uuid,
    ])
        ->expectsOutputToContain('Establecimiento reactivado')
        ->assertExitCode(0);

    expect($establishment->refresh()->status)->toBe(ActiveStatus::Active);
});

it('returns success without changing updated_at when deactivating an already inactive establishment', function () {
    $establishment = Establishment::factory()->create([
        'status' => ActiveStatus::Inactive,
    ]);
    DB::table('establishments')->where('id', $establishment->id)->update([
        'updated_at' => now()->subDay(),
    ]);
    $establishment->refresh();
    $updatedAt = $establishment->updated_at;

    $this->artisan('establishment:deactivate', [
        'uuid' => $establishment->uuid,
    ])
        ->expectsOutputToContain('sin cambios')
        ->assertExitCode(0);

    $establishment->refresh();

    expect($establishment->status)->toBe(ActiveStatus::Inactive)
        ->and($establishment->updated_at->equalTo($updatedAt))->toBeTrue()
        ->and(Establishment::count())->toBe(1);
});

it('returns success without changing updated_at when reactivating an already active establishment', function () {
    $establishment = Establishment::factory()->create();
    DB::table('establishments')->where('id', $establishment->id)->update([
        'updated_at' => now()->subDay(),
    ]);
    $establishment->refresh();
    $updatedAt = $establishment->updated_at;

    $this->artisan('establishment:reactivate', [
        'uuid' => $establishment->uuid,
    ])
        ->expectsOutputToContain('sin cambios')
        ->assertExitCode(0);

    $establishment->refresh();

    expect($establishment->status)->toBe(ActiveStatus::Active)
        ->and($establishment->updated_at->equalTo($updatedAt))->toBeTrue()
        ->and(Establishment::count())->toBe(1);
});

it('keeps venues and links when changing the establishment status', function () {
    $establishment = Establishment::factory()->create();
    $user = User::factory()->create();
    $venue = Venue::factory()->for($establishment)->create();
    $link = EstablishmentUser::factory()
        ->for($establishment)
        ->for($user)
        ->create();

    $this->artisan('establishment:deactivate', [
        'uuid' => $establishment->uuid,
    ])->assertExitCode(0);

    $this->artisan('establishment:reactivate', [
        'uuid' => $establishment->uuid,
    ])->assertExitCode(0);

    expect(Establishment::count())->toBe(1)
        ->and(Venue::count())->toBe(1)
        ->and(EstablishmentUser::count())->toBe(1)
        ->and($venue->refresh()->status)->toBe(ActiveStatus::Active)
        ->and($link->refresh()->status)->toBe(ActiveStatus::Active);
});
