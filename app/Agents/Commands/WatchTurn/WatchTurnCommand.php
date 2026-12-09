<?php

declare(strict_types=1);

namespace App\Agents\Commands\WatchTurn;

use App\Agents\AgentCommand;
use App\Bus\Attributes\HandledBy;

/**
 * The queue worker looks at a running turn once; the answer is whether its container still runs.
 *
 * @extends AgentCommand<bool>
 */
#[HandledBy(WatchTurnHandler::class)]
final readonly class WatchTurnCommand extends AgentCommand
{
    public function __construct(public string $sessionId, public string $turnId) {}
}
