<?php

namespace App\Actions\Tenancy;

use App\Enums\ActiveStatus;
use App\Exceptions\Tenancy\TenancyRuleViolation;
use App\Models\Establishment;
use App\Models\EstablishmentUser;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class LinkUserToEstablishment
{
    public function execute(string $establishmentUuid, string $email): EstablishmentUser
    {
        return DB::transaction(function () use ($establishmentUuid, $email): EstablishmentUser {
            $establishment = Establishment::query()
                ->where('uuid', $establishmentUuid)
                ->lockForUpdate()
                ->first();

            if ($establishment === null) {
                throw new TenancyRuleViolation('El establecimiento no existe');
            }

            if ($establishment->status !== ActiveStatus::Active) {
                throw new TenancyRuleViolation('El establecimiento está desactivado');
            }

            $user = User::query()
                ->where('email', $email)
                ->lockForUpdate()
                ->first();

            if ($user === null) {
                throw new TenancyRuleViolation('El usuario no existe');
            }

            if (! $user->isEnabledForLink()) {
                throw new TenancyRuleViolation('El usuario no está habilitado');
            }

            $duplicateExists = EstablishmentUser::query()
                ->where('user_id', $user->id)
                ->where('establishment_id', $establishment->id)
                ->exists();

            if ($duplicateExists) {
                throw new TenancyRuleViolation('El usuario ya tiene un vínculo con el establecimiento');
            }

            try {
                $link = new EstablishmentUser;
                $link->user_id = $user->id;
                $link->establishment_id = $establishment->id;
                $link->status = ActiveStatus::Active;
                $link->save();
            } catch (UniqueConstraintViolationException) {
                throw new TenancyRuleViolation('El usuario ya tiene un vínculo con el establecimiento');
            }

            return $link;
        });
    }
}
