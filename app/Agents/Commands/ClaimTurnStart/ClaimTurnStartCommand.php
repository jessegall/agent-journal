<?php

declare(strict_types=1);

namespace App\Agents\Commands\ClaimTurnStart;

use App\Agents\AgentCommand;
use App\Bus\Attributes\HandledBy;

/**
 * @extends AgentCommand<bool>
 */
#[HandledBy(ClaimTurnStartHandler::class)]
final readonly class ClaimTurnStartCommand extends AgentCommand
{
    public function __construct(public string $sessionId, public string $turnId) {}
}
