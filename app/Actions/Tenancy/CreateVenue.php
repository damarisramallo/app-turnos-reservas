<?php

namespace App\Actions\Tenancy;

use App\Enums\ActiveStatus;
use App\Exceptions\Tenancy\TenancyRuleViolation;
use App\Models\Establishment;
use App\Models\Venue;
use App\Support\Names\NameNormalizer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class CreateVenue
{
    public function execute(string $establishmentUuid, string $name, string $address): Venue
    {
        return DB::transaction(function () use ($establishmentUuid, $name, $address): Venue {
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

            $normalizedName = NameNormalizer::validate($name);
            $trimmedAddress = trim($address);

            if ($trimmedAddress === '') {
                throw new TenancyRuleViolation('La dirección es obligatoria');
            }

            $duplicateExists = Venue::query()
                ->where('establishment_id', $establishment->id)
                ->where('name_normalized', $normalizedName)
                ->exists();

            if ($duplicateExists) {
                throw new TenancyRuleViolation('Ya existe una sede con ese nombre en el establecimiento');
            }

            try {
                $venue = new Venue;
                $venue->establishment_id = $establishment->id;
                $venue->name = trim($name);
                $venue->name_normalized = $normalizedName;
                $venue->address = $trimmedAddress;
                $venue->status = ActiveStatus::Active;
                $venue->save();
            } catch (UniqueConstraintViolationException) {
                throw new TenancyRuleViolation('Ya existe una sede con ese nombre en el establecimiento');
            }

            return $venue;
        });
    }
}
