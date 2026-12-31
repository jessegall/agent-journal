<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\EndRecordShareWithAgent;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Records\RecordReference;

/**
 * Takes a record of the actor back from one agent.
 *
 * @extends Command<null>
 */
final readonly class EndRecordShareWithAgentCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public RecordReference $record, public string $agentActorId) {}
}
