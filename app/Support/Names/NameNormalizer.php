<?php

namespace App\Support\Names;

use Illuminate\Support\Str;

final class NameNormalizer
{
    public static function normalize(string $name): string
    {
        return Str::squish(Str::lower(trim($name)));
    }
}
