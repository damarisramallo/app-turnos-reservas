<?php

namespace App\Console\Commands\Tenancy;

use App\Actions\Tenancy\CreateVenue;
use App\Exceptions\Tenancy\TenancyRuleViolation;
use Illuminate\Console\Command;

final class CreateVenueCommand extends Command
{
    protected $signature = 'venue:create
        {establishment-uuid : UUID del establecimiento}
        {name : Nombre de la sede}
        {address : Dirección de la sede}';

    protected $description = 'Crea una sede activa en un establecimiento activo';

    public function handle(CreateVenue $createVenue): int
    {
        try {
            $venue = $createVenue->execute(
                (string) $this->argument('establishment-uuid'),
                (string) $this->argument('name'),
                (string) $this->argument('address'),
            );
        } catch (TenancyRuleViolation $exception) {
            $this->error($exception->getMessage());

            return self::INVALID;
        }

        $this->info("Sede creada: {$venue->uuid}");

        return self::SUCCESS;
    }
}
