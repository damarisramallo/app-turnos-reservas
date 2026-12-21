<?php

use App\Enums\ActiveStatus;
use App\Models\Establishment;
use App\Models\Venue;
use Illuminate\Support\Facades\Artisan;

it('creates an active establishment with its main venue', function () {
    $exitCode = Artisan::call('establishment:create', [
        'name' => '  CrossFit   Norte  ',
        'address' => '  Av. Siempre Viva 123  ',
        '--venue-name' => '  Sede   Centro  ',
    ]);

    $establishment = Establishment::sole();
    $venue = Venue::sole();
    $output = Artisan::output();

    expect($exitCode)->toBe(0)
        ->and($output)->toContain($establishment->uuid)
        ->and($output)->toContain($venue->uuid)
        ->and($establishment->name)->toBe('CrossFit   Norte')
        ->and($establishment->name_normalized)->toBe('crossfit norte')
        ->and($establishment->timezone)->toBe('America/Argentina/Buenos_Aires')
        ->and($establishment->status)->toBe(ActiveStatus::Active)
        ->and($establishment->uuid)->not->toBeEmpty()
        ->and($venue->establishment_id)->toBe($establishment->id)
        ->and($venue->name)->toBe('Sede   Centro')
        ->and($venue->name_normalized)->toBe('sede centro')
        ->and($venue->address)->toBe('Av. Siempre Viva 123')
        ->and($venue->status)->toBe(ActiveStatus::Active);
});

it('uses Sede principal when the venue name is omitted', function () {
    $exitCode = Artisan::call('establishment:create', [
        'name' => 'CrossFit Norte',
        'address' => 'Av. Siempre Viva 123',
    ]);

    expect($exitCode)->toBe(0)
        ->and(Venue::sole()->name)->toBe('Sede principal');
});

it('accepts a provided valid timezone', function () {
    $exitCode = Artisan::call('establishment:create', [
        'name' => 'CrossFit Norte',
        'address' => 'Av. Siempre Viva 123',
        '--timezone' => 'Europe/Madrid',
    ]);

    expect($exitCode)->toBe(0)
        ->and(Establishment::sole()->timezone)->toBe('Europe/Madrid');
});

it('rejects a missing address without creating anything', function () {
    $this->artisan('establishment:create', [
        'name' => 'CrossFit Norte',
        'address' => '   ',
    ])
        ->expectsOutputToContain('La dirección es obligatoria')
        ->assertExitCode(2);

    expect(Establishment::count())->toBe(0)
        ->and(Venue::count())->toBe(0);
});

it('rejects an invalid timezone without creating anything', function () {
    $this->artisan('establishment:create', [
        'name' => 'CrossFit Norte',
        'address' => 'Av. Siempre Viva 123',
        '--timezone' => 'Not/AZone',
    ])
        ->expectsOutputToContain('La zona horaria no es válida')
        ->assertExitCode(2);

    expect(Establishment::count())->toBe(0)
        ->and(Venue::count())->toBe(0);
});

it('rejects a missing name', function () {
    $this->artisan('establishment:create', [
        'name' => '   ',
        'address' => 'Av. Siempre Viva 123',
    ])
        ->expectsOutputToContain('El nombre es obligatorio')
        ->assertExitCode(2);

    expect(Establishment::count())->toBe(0);
});

it('rejects a name longer than 255 characters', function () {
    $this->artisan('establishment:create', [
        'name' => str_repeat('a', 256),
        'address' => 'Av. Siempre Viva 123',
    ])
        ->expectsOutputToContain('El nombre no puede superar 255 caracteres')
        ->assertExitCode(2);

    expect(Establishment::count())->toBe(0);
});

it('rejects a repeated establishment name ignoring case and spaces', function () {
    Establishment::factory()->create(['name' => 'CrossFit Norte']);

    $this->artisan('establishment:create', [
        'name' => '  crossfit   norte ',
        'address' => 'Av. Siempre Viva 123',
    ])
        ->expectsOutputToContain('Ya existe un establecimiento con ese nombre')
        ->assertExitCode(2);

    expect(Establishment::count())->toBe(1)
        ->and(Venue::count())->toBe(0);
});

it('allows establishment names that differ only in accents', function () {
    $firstExitCode = Artisan::call('establishment:create', [
        'name' => 'Box Ñandú',
        'address' => 'Calle 123',
    ]);

    $secondExitCode = Artisan::call('establishment:create', [
        'name' => 'Box Nandu',
        'address' => 'Calle 456',
    ]);

    expect($firstExitCode)->toBe(0)
        ->and($secondExitCode)->toBe(0)
        ->and(Establishment::count())->toBe(2)
        ->and(Venue::count())->toBe(2);
});

it('associates the main venue with the correct establishment', function () {
    $exitCode = Artisan::call('establishment:create', [
        'name' => 'CrossFit Norte',
        'address' => 'Av. Siempre Viva 123',
        '--venue-name' => 'Sede Centro',
    ]);

    $establishment = Establishment::sole();

    expect($exitCode)->toBe(0)
        ->and($establishment->venues()->count())->toBe(1)
        ->and($establishment->venues()->sole()->address)->toBe('Av. Siempre Viva 123');
});

it('rolls back the establishment when the main venue cannot be created', function () {
    $this->artisan('establishment:create', [
        'name' => 'CrossFit Norte',
        'address' => 'Av. Siempre Viva 123',
        '--venue-name' => str_repeat('a', 256),
    ])
        ->expectsOutputToContain('El nombre no puede superar 255 caracteres')
        ->assertExitCode(2);

    expect(Establishment::count())->toBe(0)
        ->and(Venue::count())->toBe(0);
});
