<?php

use App\Enums\ActiveStatus;
use App\Models\Establishment;
use App\Models\Venue;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

it('creates an active venue with a public uuid and its establishment', function () {
    $establishment = Establishment::factory()->create();
    $venue = Venue::factory()->for($establishment)->create([
        'name' => 'Sede Centro',
        'address' => 'Av. Siempre Viva 123',
    ]);

    expect($venue->status)->toBe(ActiveStatus::Active)
        ->and(Str::isUuid($venue->uuid))->toBeTrue()
        ->and($venue->establishment->is($establishment))->toBeTrue()
        ->and($venue->name_normalized)->toBe('sede centro');
});

it('rejects duplicate venue names in the same establishment regardless of case and spaces', function () {
    $establishment = Establishment::factory()->create();

    Venue::factory()->for($establishment)->create(['name' => 'Sede Centro']);

    expect(fn () => Venue::factory()->for($establishment)->create(['name' => '  sede   centro ']))
        ->toThrow(QueryException::class);
});

it('allows the same venue name in different establishments', function () {
    $firstEstablishment = Establishment::factory()->create();
    $secondEstablishment = Establishment::factory()->create();

    $first = Venue::factory()->for($firstEstablishment)->create(['name' => 'Sede Centro']);
    $second = Venue::factory()->for($secondEstablishment)->create(['name' => 'Sede Centro']);

    expect($first->name_normalized)->toBe($second->name_normalized)
        ->and($first->establishment_id)->not->toBe($second->establishment_id);
});

it('keeps accented venue names distinct from unaccented ones', function () {
    $establishment = Establishment::factory()->create();

    $accented = Venue::factory()->for($establishment)->create(['name' => 'Sede Ñandú']);
    $plain = Venue::factory()->for($establishment)->create(['name' => 'Sede Nandu']);

    expect($accented->name_normalized)->not->toBe($plain->name_normalized);
});

it('restricts deleting an establishment that has venues', function () {
    $establishment = Establishment::factory()->create();
    Venue::factory()->for($establishment)->create();

    expect(fn () => $establishment->delete())
        ->toThrow(QueryException::class);

    expect(Venue::query()->count())->toBe(1);
});

it('can create an inactive venue for tests', function () {
    $venue = Venue::factory()->inactive()->create();

    expect($venue->status)->toBe(ActiveStatus::Inactive);
});
