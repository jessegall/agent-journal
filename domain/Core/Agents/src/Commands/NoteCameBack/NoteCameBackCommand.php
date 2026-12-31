<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\NoteCameBack;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Core\Agents\Commands\AgentCommand;

/**
 * Notes that an agent that dropped out ended a turn well, so its tries count from the first one again.
 *
 * @extends AgentCommand<void>
 */
#[InternalCommand]
final readonly class NoteCameBackCommand extends AgentCommand
{
    public function __construct(public string $actorId) {}
}
