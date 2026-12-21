<?php

namespace App\Console\Commands\Tenancy;

use App\Actions\Tenancy\DeactivateEstablishment;
use Illuminate\Console\Command;

final class DeactivateEstablishmentCommand extends Command
{
    protected $signature = 'establishment:deactivate
        {uuid : UUID del establecimiento}';

    protected $description = 'Desactiva un establecimiento activo';

    public function handle(DeactivateEstablishment $deactivateEstablishment): int
    {
        $result = $deactivateEstablishment->execute(
            (string) $this->argument('uuid'),
        );

        $this->info($result->changed
            ? 'Establecimiento desactivado.'
            : 'Establecimiento sin cambios.');

        return self::SUCCESS;
    }
}
