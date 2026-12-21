<?php

namespace App\Console\Commands\Tenancy;

use App\Actions\Tenancy\CreateEstablishment;
use App\Exceptions\Tenancy\TenancyRuleViolation;
use Illuminate\Console\Command;

final class CreateEstablishmentCommand extends Command
{
    protected $signature = 'establishment:create
        {name : Nombre del establecimiento}
        {address : Dirección de la sede principal}
        {--timezone= : Zona horaria IANA}
        {--venue-name= : Nombre de la sede principal}';

    protected $description = 'Crea un establecimiento activo con su sede principal';

    public function handle(CreateEstablishment $createEstablishment): int
    {
        try {
            $result = $createEstablishment->execute(
                (string) $this->argument('name'),
                $this->option('timezone') !== null ? (string) $this->option('timezone') : null,
                $this->option('venue-name') !== null ? (string) $this->option('venue-name') : null,
                (string) $this->argument('address'),
            );
        } catch (TenancyRuleViolation $exception) {
            $this->error($exception->getMessage());

            return self::INVALID;
        }

        $this->info("Establecimiento creado: {$result->establishment->uuid}");
        $this->line("Sede principal: {$result->mainVenue->uuid}");

        return self::SUCCESS;
    }
}
