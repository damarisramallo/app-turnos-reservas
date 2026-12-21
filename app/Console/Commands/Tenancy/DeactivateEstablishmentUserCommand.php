<?php

namespace App\Console\Commands\Tenancy;

use App\Actions\Tenancy\DeactivateEstablishmentUser;
use App\Exceptions\Tenancy\TenancyRuleViolation;
use Illuminate\Console\Command;

final class DeactivateEstablishmentUserCommand extends Command
{
    protected $signature = 'establishment:deactivate-link
        {establishment-uuid : UUID del establecimiento}
        {email : Email del usuario}';

    protected $description = 'Desactiva el vínculo de un usuario con un establecimiento';

    public function handle(DeactivateEstablishmentUser $deactivateEstablishmentUser): int
    {
        try {
            $result = $deactivateEstablishmentUser->execute(
                (string) $this->argument('establishment-uuid'),
                (string) $this->argument('email'),
            );
        } catch (TenancyRuleViolation $exception) {
            $this->error($exception->getMessage());

            return self::INVALID;
        }

        $this->info($result->changed
            ? 'Vínculo desactivado.'
            : 'Vínculo sin cambios.');

        return self::SUCCESS;
    }
}
