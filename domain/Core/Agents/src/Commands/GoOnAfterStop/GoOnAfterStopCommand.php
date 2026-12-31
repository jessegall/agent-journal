<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\GoOnAfterStop;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Core\Agents\Commands\AgentCommand;

/**
 * Has an agent go on after a stop: its own note goes, and those that stopped with it go on too.
 *
 * @extends AgentCommand<void>
 */
#[InternalCommand]
final readonly class GoOnAfterStopCommand extends AgentCommand
{
    public function __construct(public string $actorId) {}
}
