<?php

namespace App\Models;

use App\Enums\ActiveStatus;
use App\Models\Concerns\HasPublicUuid;
use App\Support\Names\NameNormalizer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'address'])]
#[Hidden(['name_normalized'])]
class Venue extends Model
{
    use HasFactory, HasPublicUuid;

    protected $attributes = [
        'status' => 'active',
    ];

    protected static function booted(): void
    {
        static::creating(function (Venue $venue): void {
            $venue->name_normalized = NameNormalizer::normalize($venue->name);
        });
    }

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class);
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
