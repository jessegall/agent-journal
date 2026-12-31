<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ShareRecordWithAgent;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Records\RecordReference;

/**
 * Has one agent find a record of the actor, and read one only its viewers read.
 *
 * @extends Command<null>
 */
final readonly class ShareRecordWithAgentCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public RecordReference $record, public string $agentActorId) {}
}
