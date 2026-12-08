<?php

declare(strict_types=1);

namespace App\Agents\Commands\SettleTurnDispatch;

use App\Agents\AgentCommand;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;

/**
 * After its start the dispatcher's child settles the dispatch: done once the turn left its reservation, else taken
 * again shortly, such as after a start that failed before its container ran.
 *
 * @extends AgentCommand<null>
 */
#[HandledBy(SettleTurnDispatchHandler::class)]
#[CommandEntryAttribute(CommandEntry::DriverWorker, 'turn dispatch settlement')]
final readonly class SettleTurnDispatchCommand extends AgentCommand
{
    public function __construct(public string $id, public string $claim) {}
}
