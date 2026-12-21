<?php

namespace App\Console\Commands\Tenancy;

use App\Actions\Tenancy\ReactivateEstablishmentUser;
use App\Exceptions\Tenancy\TenancyRuleViolation;
use Illuminate\Console\Command;

final class ReactivateEstablishmentUserCommand extends Command
{
    protected $signature = 'establishment:reactivate-link
        {establishment-uuid : UUID del establecimiento}
        {email : Email del usuario}';

    protected $description = 'Reactiva el vínculo de un usuario con un establecimiento';

    public function handle(ReactivateEstablishmentUser $reactivateEstablishmentUser): int
    {
        try {
            $result = $reactivateEstablishmentUser->execute(
                (string) $this->argument('establishment-uuid'),
                (string) $this->argument('email'),
            );
        } catch (TenancyRuleViolation $exception) {
            $this->error($exception->getMessage());

            return self::INVALID;
        }

        $this->info($result->changed
            ? 'Vínculo reactivado.'
            : 'Vínculo sin cambios.');

        return self::SUCCESS;
    }
}
