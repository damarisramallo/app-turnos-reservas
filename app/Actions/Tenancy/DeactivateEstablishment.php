<?php

namespace App\Actions\Tenancy;

use App\Actions\Tenancy\Concerns\TransitionsActiveStatus;
use App\Actions\Tenancy\Data\StatusChangeResult;
use App\Enums\ActiveStatus;
use App\Models\Establishment;
use Illuminate\Support\Facades\DB;

final class DeactivateEstablishment
{
    use TransitionsActiveStatus;

    public function execute(string $uuid): StatusChangeResult
    {
        return DB::transaction(function () use ($uuid): StatusChangeResult {
            $establishment = Establishment::query()
                ->where('uuid', $uuid)
                ->lockForUpdate()
                ->firstOrFail();

            return $this->transition($establishment, ActiveStatus::Inactive);
        });
    }
}
