<?php

declare(strict_types=1);

namespace App\Agents\Commands\AdmitTurnDispatch;

use App\Agents\AgentCommand;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;

/**
 * The dispatcher's child admits the turn it holds the claim for, and answers whether its container is to be started
 * now: a busy session makes the turn wait, a closed one or a turn already under way settles the dispatch.
 *
 * @extends AgentCommand<bool>
 */
#[HandledBy(AdmitTurnDispatchHandler::class)]
#[CommandEntryAttribute(CommandEntry::DriverWorker, 'turn preparation')]
final readonly class AdmitTurnDispatchCommand extends AgentCommand
{
    public function __construct(public string $id, public string $claim) {}
}
