<?php

namespace App\Actions\Tenancy\Data;

use App\Models\Establishment;
use App\Models\Venue;

final readonly class CreateEstablishmentResult
{
    public function __construct(
        public Establishment $establishment,
        public Venue $mainVenue,
    ) {}
}
