<?php

namespace App\Models;

use App\Enums\ActiveStatus;
use App\Models\Concerns\HasPublicUuid;
use App\Support\Names\NameNormalizer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'timezone'])]
#[Hidden(['name_normalized'])]
class Establishment extends Model
{
    use HasFactory, HasPublicUuid;

    protected $attributes = [
        'timezone' => 'America/Argentina/Buenos_Aires',
        'status' => 'active',
    ];

    protected static function booted(): void
    {
        static::creating(function (Establishment $establishment): void {
            $establishment->name_normalized = self::normalizeName($establishment->name);
        });
    }

    public function venues(): HasMany
    {
        return $this->hasMany(Venue::class);
    }

    public function establishmentLinks(): HasMany
    {
        return $this->hasMany(EstablishmentUser::class);
    }

    public static function normalizeName(string $name): string
    {
        return NameNormalizer::normalize($name);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ActiveStatus::class,
        ];
    }
}
