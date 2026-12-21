<?php

namespace App\Console\Commands\Tenancy;

use App\Actions\Tenancy\ReactivateVenue;
use App\Exceptions\Tenancy\TenancyRuleViolation;
use Illuminate\Console\Command;

final class ReactivateVenueCommand extends Command
{
    protected $signature = 'venue:reactivate
        {uuid : UUID de la sede}';

    protected $description = 'Reactiva una sede inactiva si su establecimiento está activo';

    public function handle(ReactivateVenue $reactivateVenue): int
    {
        try {
            $result = $reactivateVenue->execute(
                (string) $this->argument('uuid'),
            );
        } catch (TenancyRuleViolation $exception) {
            $this->error($exception->getMessage());

            return self::INVALID;
        }

        $this->info($result->changed
            ? 'Sede reactivada.'
            : 'Sede sin cambios.');

        return self::SUCCESS;
    }
}
