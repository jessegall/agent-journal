<?php

declare(strict_types=1);

namespace App\Agents\Commands\ClaimTurnDispatch;

use App\Agents\AgentCommand;
use App\Agents\Data\TurnDispatchClaim;
use App\Bus\Attributes\HandledBy;

/**
 * The dispatcher takes the turn due longest under a new claim; none is due when it answers nothing.
 *
 * @extends AgentCommand<TurnDispatchClaim>
 */
#[HandledBy(ClaimTurnDispatchHandler::class)]
final readonly class ClaimTurnDispatchCommand extends AgentCommand {}
