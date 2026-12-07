<?php

declare(strict_types=1);

namespace App\Agents\Commands\PrepareAgentTurn;

use App\Agents\AgentCommand;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\TurnAdmission;

/**
 * The queue worker binds a turn request to the agent's running session and admits it, in one transaction, before
 * its container is made.
 *
 * @extends AgentCommand<TurnAdmission>
 */
#[HandledBy(PrepareAgentTurnHandler::class)]
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class PrepareAgentTurnCommand extends AgentCommand
{
    public function __construct(public TurnRequest $request) {}
}
