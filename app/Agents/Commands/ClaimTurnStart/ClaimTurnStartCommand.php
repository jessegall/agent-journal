<?php

declare(strict_types=1);

namespace App\Agents\Commands\ClaimTurnStart;

use App\Agents\AgentCommand;

/**
 * @extends AgentCommand<bool>
 *
 * @deprecated
 */
final readonly class ClaimTurnStartCommand extends AgentCommand
{
    public function __construct(public string $sessionId, public string $turnId) {}
}
