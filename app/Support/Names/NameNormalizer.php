<?php

namespace App\Support\Names;

use App\Exceptions\Tenancy\TenancyRuleViolation;
use Illuminate\Support\Str;

final class NameNormalizer
{
    public static function normalize(string $name): string
    {
        return Str::squish(Str::lower(trim($name)));
    }

    public static function validate(string $name): string
    {
        $trimmed = trim($name);

        if ($trimmed === '') {
            throw new TenancyRuleViolation('El nombre es obligatorio');
        }

        if (mb_strlen($trimmed) > 255) {
            throw new TenancyRuleViolation('El nombre no puede superar 255 caracteres');
        }

        return self::normalize($name);
    }
}
