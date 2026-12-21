<?php

namespace App\Actions\Tenancy\Data;

use App\Enums\ActiveStatus;

final readonly class StatusChangeResult
{
    public function __construct(
        public bool $changed,
        public ActiveStatus $status,
    ) {}
}
