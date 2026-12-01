<?php

use App\Enums\ActiveStatus;
use App\Models\Establishment;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

it('creates an active establishment with a public uuid and default timezone', function () {
    $establishment = Establishment::factory()->create(['name' => 'CrossFit Norte']);

    expect($establishment->status)->toBe(ActiveStatus::Active)
        ->and($establishment->timezone)->toBe('America/Argentina/Buenos_Aires')
        ->and(Str::isUuid($establishment->uuid))->toBeTrue();
});

it('assigns a different uuid to each establishment', function () {
    $first = Establishment::factory()->create();
    $second = Establishment::factory()->create();

    expect($first->uuid)->not->toBe($second->uuid);
});

it('stores a normalized name without removing accents', function () {
    $establishment = Establishment::factory()->create(['name' => '  Box   Ñandú  ']);

    expect($establishment->name_normalized)->toBe('box ñandú');
});

it('rejects duplicate normalized names regardless of case and spaces', function () {
    Establishment::factory()->create(['name' => 'CrossFit Norte']);

    expect(fn () => Establishment::factory()->create(['name' => '  crossfit   norte ']))
        ->toThrow(QueryException::class);
});

it('allows names that differ only by accents', function () {
    $accented = Establishment::factory()->create(['name' => 'Box Ñandú']);
    $plain = Establishment::factory()->create(['name' => 'Box Nandu']);

    expect($accented->name_normalized)->not->toBe($plain->name_normalized);
});
