<?php

use App\Enums\ActiveStatus;
use App\Models\Establishment;
use App\Models\Venue;
use Illuminate\Support\Facades\DB;

it('deactivates an active venue without changing its establishment', function () {
    $establishment = Establishment::factory()->create();
    $venue = Venue::factory()->for($establishment)->create();

    $this->artisan('venue:deactivate', [
        'uuid' => $venue->uuid,
    ])
        ->expectsOutputToContain('Sede desactivada')
        ->assertExitCode(0);

    expect($venue->refresh()->status)->toBe(ActiveStatus::Inactive)
        ->and($establishment->refresh()->status)->toBe(ActiveStatus::Active);
});

it('reactivates an inactive venue when its establishment is active', function () {
    $establishment = Establishment::factory()->create();
    $venue = Venue::factory()->for($establishment)->inactive()->create();

    $this->artisan('venue:reactivate', [
        'uuid' => $venue->uuid,
    ])
        ->expectsOutputToContain('Sede reactivada')
        ->assertExitCode(0);

    expect($venue->refresh()->status)->toBe(ActiveStatus::Active)
        ->and($venue->name)->not->toBeEmpty()
        ->and($venue->address)->not->toBeEmpty();
});

it('rejects reactivating an inactive venue when its establishment is inactive', function () {
    $establishment = Establishment::factory()->create([
        'status' => ActiveStatus::Inactive,
    ]);
    $venue = Venue::factory()->for($establishment)->inactive()->create();

    $this->artisan('venue:reactivate', [
        'uuid' => $venue->uuid,
    ])
        ->expectsOutputToContain('El establecimiento está desactivado')
        ->assertExitCode(2);

    expect($venue->refresh()->status)->toBe(ActiveStatus::Inactive);
});

it('returns success without changing updated_at when deactivating an already inactive venue', function () {
    $establishment = Establishment::factory()->create();
    $venue = Venue::factory()->for($establishment)->inactive()->create();
    DB::table('venues')->where('id', $venue->id)->update([
        'updated_at' => now()->subDay(),
    ]);
    $venue->refresh();
    $updatedAt = $venue->updated_at;

    $this->artisan('venue:deactivate', [
        'uuid' => $venue->uuid,
    ])
        ->expectsOutputToContain('sin cambios')
        ->assertExitCode(0);

    $venue->refresh();

    expect($venue->status)->toBe(ActiveStatus::Inactive)
        ->and($venue->updated_at->equalTo($updatedAt))->toBeTrue()
        ->and(Venue::count())->toBe(1);
});

it('returns success without changing updated_at when reactivating an already active venue', function () {
    $establishment = Establishment::factory()->create();
    $venue = Venue::factory()->for($establishment)->create();
    DB::table('venues')->where('id', $venue->id)->update([
        'updated_at' => now()->subDay(),
    ]);
    $venue->refresh();
    $updatedAt = $venue->updated_at;

    $this->artisan('venue:reactivate', [
        'uuid' => $venue->uuid,
    ])
        ->expectsOutputToContain('sin cambios')
        ->assertExitCode(0);

    $venue->refresh();

    expect($venue->status)->toBe(ActiveStatus::Active)
        ->and($venue->updated_at->equalTo($updatedAt))->toBeTrue()
        ->and(Venue::count())->toBe(1);
});

it('allows all venues of an establishment to remain inactive', function () {
    $establishment = Establishment::factory()->create();
    $firstVenue = Venue::factory()->for($establishment)->create();
    $secondVenue = Venue::factory()->for($establishment)->create();

    $this->artisan('venue:deactivate', [
        'uuid' => $firstVenue->uuid,
    ])->assertExitCode(0);

    $this->artisan('venue:deactivate', [
        'uuid' => $secondVenue->uuid,
    ])->assertExitCode(0);

    expect($firstVenue->refresh()->status)->toBe(ActiveStatus::Inactive)
        ->and($secondVenue->refresh()->status)->toBe(ActiveStatus::Inactive)
        ->and(Venue::count())->toBe(2)
        ->and($establishment->refresh()->status)->toBe(ActiveStatus::Active);
});
