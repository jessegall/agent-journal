<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\ReceiveIntegrationReturn;

use App\Bus\Contracts\CommandHandler;
use App\Connections\Integrations\AuthorizationReturn;
use App\Connections\Integrations\Enums\AttemptPhase;
use Carbon\CarbonImmutable;

/**
 * Checks the provider's return and exchanges its code once.
 */
final readonly class ReceiveIntegrationReturnHandler implements CommandHandler
{
    public function __construct(private AuthorizationReturn $returns) {}

    public function handle(ReceiveIntegrationReturnCommand $command): AttemptPhase
    {
        return $this->returns->receive(
            $command->module,
            $command->stage,
            $command->answer,
            $command->cookies,
            CarbonImmutable::now(),
        );
    }
}
