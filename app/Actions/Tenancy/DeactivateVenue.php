<?php

namespace App\Actions\Tenancy;

use App\Actions\Tenancy\Concerns\TransitionsActiveStatus;
use App\Actions\Tenancy\Data\StatusChangeResult;
use App\Enums\ActiveStatus;
use App\Models\Venue;
use Illuminate\Support\Facades\DB;

final class DeactivateVenue
{
    use TransitionsActiveStatus;

    public function execute(string $uuid): StatusChangeResult
    {
        return DB::transaction(function () use ($uuid): StatusChangeResult {
            $venue = Venue::query()
                ->where('uuid', $uuid)
                ->lockForUpdate()
                ->firstOrFail();

            return $this->transition($venue, ActiveStatus::Inactive);
        });
    }
}
