<?php

declare(strict_types=1);

namespace App\Agents\Commands\ClaimTurnDispatch;

use App\Agents\AgentCommand;
use App\Agents\Data\TurnDispatchClaim;

/**
 * The dispatcher takes the turn due longest under a new claim; none is due when it answers nothing.
 *
 * @extends AgentCommand<TurnDispatchClaim>
 *
 * @deprecated
 */
final readonly class ClaimTurnDispatchCommand extends AgentCommand
{
}
