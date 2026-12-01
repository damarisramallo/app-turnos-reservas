<?php

use App\Models\Establishment;

it('normalizes establishment names for uniqueness', function (string $input, string $expected) {
    expect(Establishment::normalizeName($input))->toBe($expected);
})->with([
    'trim and collapse spaces' => ['  CrossFit   Norte  ', 'crossfit norte'],
    'lowercase with accents' => ['BOX ÑANDÚ', 'box ñandú'],
    'plain lowercase' => ['Box Nandu', 'box nandu'],
]);

it('keeps accented names distinct from unaccented names', function () {
    expect(Establishment::normalizeName('Box Ñandú'))
        ->not->toBe(Establishment::normalizeName('Box Nandu'));
});
