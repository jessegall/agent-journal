<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\CreateAgentWait;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Agents\Data\CreateAgentWaitData;

/**
 * Records that the acting agent waits for one of its running commands, so it may stop until the command ends.
 */
final readonly class CreateAgentWaitCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public CreateAgentWaitData $data,
    ) {}
}
