<?php

use App\Models\Establishment;
use App\Support\Names\NameNormalizer;

it('normalizes names for uniqueness', function (string $input, string $expected) {
    expect(NameNormalizer::normalize($input))->toBe($expected);
})->with([
    'trim and collapse spaces' => ['  CrossFit   Norte  ', 'crossfit norte'],
    'lowercase with accents' => ['BOX ÑANDÚ', 'box ñandú'],
    'plain lowercase' => ['Box Nandu', 'box nandu'],
]);

it('keeps accented names distinct from unaccented names', function () {
    expect(NameNormalizer::normalize('Box Ñandú'))
        ->not->toBe(NameNormalizer::normalize('Box Nandu'));
});

it('keeps the establishment normalization wrapper delegating to the shared normalizer', function () {
    expect(Establishment::normalizeName('  Box   Ñandú  '))
        ->toBe(NameNormalizer::normalize('  Box   Ñandú  '));
});
