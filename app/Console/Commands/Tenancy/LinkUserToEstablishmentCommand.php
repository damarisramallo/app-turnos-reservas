<?php

namespace App\Console\Commands\Tenancy;

use App\Actions\Tenancy\LinkUserToEstablishment;
use App\Exceptions\Tenancy\TenancyRuleViolation;
use Illuminate\Console\Command;

final class LinkUserToEstablishmentCommand extends Command
{
    protected $signature = 'establishment:link-user
        {establishment-uuid : UUID del establecimiento}
        {email : Email del usuario}';

    protected $description = 'Crea un vínculo activo entre un usuario habilitado y un establecimiento activo';

    public function handle(LinkUserToEstablishment $linkUserToEstablishment): int
    {
        try {
            $linkUserToEstablishment->execute(
                (string) $this->argument('establishment-uuid'),
                (string) $this->argument('email'),
            );
        } catch (TenancyRuleViolation $exception) {
            $this->error($exception->getMessage());

            return self::INVALID;
        }

        $this->info('Vínculo activo creado.');

        return self::SUCCESS;
    }
}
