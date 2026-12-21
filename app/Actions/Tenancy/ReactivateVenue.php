<?php

namespace App\Actions\Tenancy;

use App\Actions\Tenancy\Concerns\TransitionsActiveStatus;
use App\Actions\Tenancy\Data\StatusChangeResult;
use App\Enums\ActiveStatus;
use App\Exceptions\Tenancy\TenancyRuleViolation;
use App\Models\Establishment;
use App\Models\Venue;
use Illuminate\Support\Facades\DB;

final class ReactivateVenue
{
    use TransitionsActiveStatus;

    public function execute(string $uuid): StatusChangeResult
    {
        return DB::transaction(function () use ($uuid): StatusChangeResult {
            $venue = Venue::query()
                ->where('uuid', $uuid)
                ->lockForUpdate()
                ->firstOrFail();

            if ($venue->status === ActiveStatus::Active) {
                return new StatusChangeResult(false, ActiveStatus::Active);
            }

            $establishment = Establishment::query()
                ->whereKey($venue->establishment_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($establishment->status !== ActiveStatus::Active) {
                throw new TenancyRuleViolation('El establecimiento está desactivado');
            }

            return $this->transition($venue, ActiveStatus::Active);
        });
    }
}
