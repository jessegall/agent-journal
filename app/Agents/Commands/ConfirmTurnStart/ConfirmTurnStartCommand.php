<?php

declare(strict_types=1);

namespace App\Agents\Commands\ConfirmTurnStart;

use App\Agents\AgentCommand;

/**
 * @extends AgentCommand<null>
 *
 * @deprecated
 */
final readonly class ConfirmTurnStartCommand extends AgentCommand
{
    /**
     * @param  string|null  $driverGeneration  the kept driver generation that runs the turn; none for a container per turn
     */
    public function __construct(
        public string $sessionId,
        public string $turnId,
        public string $containerId,
        public string|null $driverGeneration = null,
    ) {}
}
