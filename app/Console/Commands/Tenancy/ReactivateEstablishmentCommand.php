<?php

namespace App\Console\Commands\Tenancy;

use App\Actions\Tenancy\ReactivateEstablishment;
use Illuminate\Console\Command;

final class ReactivateEstablishmentCommand extends Command
{
    protected $signature = 'establishment:reactivate
        {uuid : UUID del establecimiento}';

    protected $description = 'Reactiva un establecimiento inactivo';

    public function handle(ReactivateEstablishment $reactivateEstablishment): int
    {
        $result = $reactivateEstablishment->execute(
            (string) $this->argument('uuid'),
        );

        $this->info($result->changed
            ? 'Establecimiento reactivado.'
            : 'Establecimiento sin cambios.');

        return self::SUCCESS;
    }
}
