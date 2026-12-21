<?php

namespace App\Actions\Tenancy;

use App\Actions\Tenancy\Concerns\TransitionsActiveStatus;
use App\Actions\Tenancy\Data\StatusChangeResult;
use App\Enums\ActiveStatus;
use App\Exceptions\Tenancy\TenancyRuleViolation;
use App\Models\Establishment;
use App\Models\EstablishmentUser;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ReactivateEstablishmentUser
{
    use TransitionsActiveStatus;

    public function execute(string $establishmentUuid, string $email): StatusChangeResult
    {
        return DB::transaction(function () use ($establishmentUuid, $email): StatusChangeResult {
            $establishment = Establishment::query()
                ->where('uuid', $establishmentUuid)
                ->lockForUpdate()
                ->first();

            if ($establishment === null) {
                throw new TenancyRuleViolation('El establecimiento no existe');
            }

            $user = User::query()
                ->where('email', $email)
                ->lockForUpdate()
                ->first();

            if ($user === null) {
                throw new TenancyRuleViolation('El usuario no existe');
            }

            $link = EstablishmentUser::query()
                ->where('user_id', $user->id)
                ->where('establishment_id', $establishment->id)
                ->lockForUpdate()
                ->first();

            if ($link === null) {
                throw new TenancyRuleViolation('El vínculo no existe');
            }

            if ($link->status === ActiveStatus::Active) {
                return new StatusChangeResult(false, ActiveStatus::Active);
            }

            if ($establishment->status !== ActiveStatus::Active) {
                throw new TenancyRuleViolation('El establecimiento está desactivado');
            }

            if (! $user->isEnabledForLink()) {
                throw new TenancyRuleViolation('El usuario no está habilitado');
            }

            return $this->transition($link, ActiveStatus::Active);
        });
    }
}
