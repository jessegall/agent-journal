<?php

declare(strict_types=1);

namespace App\Agents\Commands\FailTurn;

use App\Agents\AgentCommand;
use App\Bus\Attributes\HandledBy;
use App\Sessions\Data\TurnFailure;

/**
 * The queue worker marks a turn as failed, with why, when its container could not be started; a turn that ran or
 * never was reserved is left as it is.
 *
 * @extends AgentCommand<null>
 */
#[HandledBy(FailTurnHandler::class)]
final readonly class FailTurnCommand extends AgentCommand
{
    public function __construct(public string $sessionId, public string $turnId, public TurnFailure $failure) {}
}
