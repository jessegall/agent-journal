<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\HandOverRecordToAgent;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Records\RecordReference;

/**
 * Gives a record of the actor, or of an agent below it, to another agent.
 *
 * @extends Command<null>
 */
final readonly class HandOverRecordToAgentCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public RecordReference $record, public string $agentActorId) {}
}
