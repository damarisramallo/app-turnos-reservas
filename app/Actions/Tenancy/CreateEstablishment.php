<?php

namespace App\Actions\Tenancy;

use App\Actions\Tenancy\Data\CreateEstablishmentResult;
use App\Enums\ActiveStatus;
use App\Exceptions\Tenancy\TenancyRuleViolation;
use App\Models\Establishment;
use App\Support\Names\NameNormalizer;
use DateTimeZone;
use Exception;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class CreateEstablishment
{
    public function __construct(
        private readonly CreateVenue $createVenue,
    ) {}

    public function execute(
        string $name,
        ?string $timezone,
        ?string $venueName,
        string $venueAddress,
    ): CreateEstablishmentResult {
        return DB::transaction(function () use ($name, $timezone, $venueName, $venueAddress): CreateEstablishmentResult {
            $normalizedName = NameNormalizer::validate($name);
            $resolvedTimezone = $this->validateTimezone($timezone);
            $resolvedVenueName = trim((string) $venueName) === ''
                ? 'Sede principal'
                : trim((string) $venueName);
            $resolvedVenueAddress = trim($venueAddress);

            if ($resolvedVenueAddress === '') {
                throw new TenancyRuleViolation('La dirección es obligatoria');
            }

            $duplicateExists = Establishment::query()
                ->where('name_normalized', $normalizedName)
                ->exists();

            if ($duplicateExists) {
                throw new TenancyRuleViolation('Ya existe un establecimiento con ese nombre');
            }

            try {
                $establishment = new Establishment;
                $establishment->name = trim($name);
                $establishment->name_normalized = $normalizedName;
                $establishment->timezone = $resolvedTimezone;
                $establishment->status = ActiveStatus::Active;
                $establishment->save();
            } catch (UniqueConstraintViolationException) {
                throw new TenancyRuleViolation('Ya existe un establecimiento con ese nombre');
            }

            $mainVenue = $this->createVenue->execute(
                $establishment->uuid,
                $resolvedVenueName,
                $resolvedVenueAddress,
            );

            return new CreateEstablishmentResult($establishment, $mainVenue);
        });
    }

    private function validateTimezone(?string $timezone): string
    {
        $resolved = trim((string) $timezone);

        if ($resolved === '') {
            return 'America/Argentina/Buenos_Aires';
        }

        try {
            new DateTimeZone($resolved);
        } catch (Exception) {
            throw new TenancyRuleViolation('La zona horaria no es válida');
        }

        return $resolved;
    }
}
