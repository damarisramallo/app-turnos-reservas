<?php

use App\Enums\ActiveStatus;
use App\Models\Establishment;
use App\Models\Venue;
use Illuminate\Support\Facades\Artisan;

it('creates an active venue in an active establishment', function () {
    $establishment = Establishment::factory()->create();

    $exitCode = Artisan::call('venue:create', [
        'establishment-uuid' => $establishment->uuid,
        'name' => '  Sede   Norte  ',
        'address' => '  Calle 123  ',
    ]);

    $venue = Venue::sole();

    expect($exitCode)->toBe(0)
        ->and(Artisan::output())->toContain($venue->uuid)
        ->and($venue->establishment_id)->toBe($establishment->id)
        ->and($venue->name)->toBe('Sede   Norte')
        ->and($venue->name_normalized)->toBe('sede norte')
        ->and($venue->address)->toBe('Calle 123')
        ->and($venue->status)->toBe(ActiveStatus::Active);
});

it('rejects a nonexistent establishment', function () {
    $this->artisan('venue:create', [
        'establishment-uuid' => '00000000-0000-0000-0000-000000000000',
        'name' => 'Sede Norte',
        'address' => 'Calle 123',
    ])
        ->expectsOutputToContain('El establecimiento no existe')
        ->assertExitCode(2);

    expect(Venue::count())->toBe(0);
});

it('rejects an inactive establishment', function () {
    $establishment = Establishment::factory()->create([
        'status' => ActiveStatus::Inactive,
    ]);

    $this->artisan('venue:create', [
        'establishment-uuid' => $establishment->uuid,
        'name' => 'Sede Norte',
        'address' => 'Calle 123',
    ])
        ->expectsOutputToContain('El establecimiento está desactivado')
        ->assertExitCode(2);

    expect(Venue::count())->toBe(0);
});

it('rejects a missing name', function () {
    $establishment = Establishment::factory()->create();

    $this->artisan('venue:create', [
        'establishment-uuid' => $establishment->uuid,
        'name' => '   ',
        'address' => 'Calle 123',
    ])
        ->expectsOutputToContain('El nombre es obligatorio')
        ->assertExitCode(2);

    expect(Venue::count())->toBe(0);
});

it('rejects a name longer than 255 characters', function () {
    $establishment = Establishment::factory()->create();

    $this->artisan('venue:create', [
        'establishment-uuid' => $establishment->uuid,
        'name' => str_repeat('a', 256),
        'address' => 'Calle 123',
    ])
        ->expectsOutputToContain('El nombre no puede superar 255 caracteres')
        ->assertExitCode(2);

    expect(Venue::count())->toBe(0);
});

it('rejects a missing address', function () {
    $establishment = Establishment::factory()->create();

    $this->artisan('venue:create', [
        'establishment-uuid' => $establishment->uuid,
        'name' => 'Sede Norte',
        'address' => '   ',
    ])
        ->expectsOutputToContain('La dirección es obligatoria')
        ->assertExitCode(2);

    expect(Venue::count())->toBe(0);
});

it('rejects a repeated venue name in the same establishment ignoring case and spaces', function () {
    $establishment = Establishment::factory()->create();
    Venue::factory()->for($establishment)->create(['name' => 'Sede Norte']);

    $this->artisan('venue:create', [
        'establishment-uuid' => $establishment->uuid,
        'name' => '  sede   norte ',
        'address' => 'Calle 456',
    ])
        ->expectsOutputToContain('Ya existe una sede con ese nombre en el establecimiento')
        ->assertExitCode(2);

    expect(Venue::count())->toBe(1);
});

it('allows the same venue name in different establishments', function () {
    $firstEstablishment = Establishment::factory()->create();
    $secondEstablishment = Establishment::factory()->create();

    $firstExitCode = Artisan::call('venue:create', [
        'establishment-uuid' => $firstEstablishment->uuid,
        'name' => 'Sede Norte',
        'address' => 'Calle 123',
    ]);

    $secondExitCode = Artisan::call('venue:create', [
        'establishment-uuid' => $secondEstablishment->uuid,
        'name' => 'Sede Norte',
        'address' => 'Calle 456',
    ]);

    expect($firstExitCode)->toBe(0)
        ->and($secondExitCode)->toBe(0)
        ->and(Venue::count())->toBe(2);
});

it('allows venue names that differ only in accents in the same establishment', function () {
    $establishment = Establishment::factory()->create();

    $firstExitCode = Artisan::call('venue:create', [
        'establishment-uuid' => $establishment->uuid,
        'name' => 'Sede Ñandú',
        'address' => 'Calle 123',
    ]);

    $secondExitCode = Artisan::call('venue:create', [
        'establishment-uuid' => $establishment->uuid,
        'name' => 'Sede Nandu',
        'address' => 'Calle 456',
    ]);

    expect($firstExitCode)->toBe(0)
        ->and($secondExitCode)->toBe(0)
        ->and(Venue::count())->toBe(2);
});
