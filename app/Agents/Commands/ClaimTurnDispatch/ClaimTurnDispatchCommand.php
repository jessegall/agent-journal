<?php

declare(strict_types=1);

namespace App\Agents\Commands\ClaimTurnDispatch;

use App\Agents\AgentCommand;
use App\Agents\Data\TurnDispatchClaim;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;

/**
 * The dispatcher takes the turn due longest under a new claim; none is due when it answers nothing.
 *
 * @extends AgentCommand<TurnDispatchClaim>
 */
#[HandledBy(ClaimTurnDispatchHandler::class)]
#[CommandEntryAttribute(CommandEntry::DriverWorker, 'turn dispatch claim')]
final readonly class ClaimTurnDispatchCommand extends AgentCommand {}
