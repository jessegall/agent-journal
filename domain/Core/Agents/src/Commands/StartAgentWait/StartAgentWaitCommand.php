<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\StartAgentWait;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Data\StartAgentWaitData;

/**
 * Records that the acting agent waits for one of its running commands, so it may stop until the command ends.
 *
 * @extends Command<null>
 */
final readonly class StartAgentWaitCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  StartAgentWaitData  $data
     * @param  Option<string>  $inboxId  the inbox the agent works in and goes on in after the command; none outside one
     */
    public function __construct(
        public StartAgentWaitData $data,
        public Option $inboxId = new None(),
    ) {}
}
