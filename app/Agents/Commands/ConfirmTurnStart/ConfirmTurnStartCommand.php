<?php

declare(strict_types=1);

namespace App\Agents\Commands\ConfirmTurnStart;

use App\Agents\AgentCommand;
use App\Bus\Attributes\HandledBy;

/**
 * @extends AgentCommand<null>
 */
#[HandledBy(ConfirmTurnStartHandler::class)]
final readonly class ConfirmTurnStartCommand extends AgentCommand
{
    public function __construct(public string $sessionId, public string $turnId, public string $containerId) {}
}
