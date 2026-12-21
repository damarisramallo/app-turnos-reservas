<?php

namespace App\Console\Commands\Tenancy;

use App\Actions\Tenancy\DeactivateVenue;
use Illuminate\Console\Command;

final class DeactivateVenueCommand extends Command
{
    protected $signature = 'venue:deactivate
        {uuid : UUID de la sede}';

    protected $description = 'Desactiva una sede activa';

    public function handle(DeactivateVenue $deactivateVenue): int
    {
        $result = $deactivateVenue->execute(
            (string) $this->argument('uuid'),
        );

        $this->info($result->changed
            ? 'Sede desactivada.'
            : 'Sede sin cambios.');

        return self::SUCCESS;
    }
}
