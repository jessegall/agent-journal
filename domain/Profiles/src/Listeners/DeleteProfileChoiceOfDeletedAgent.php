<?php

declare(strict_types=1);

namespace Domain\Profiles\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Profiles\Commands\DeleteAgentProfile\DeleteAgentProfileCommand;

/**
 * Takes a deleted agent off the profile it worked by.
 */
final readonly class DeleteProfileChoiceOfDeletedAgent
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Deletes the choice; the profile stays.
     */
    public function handle(AgentDeleted $deleted): void
    {
        $this->commands->dispatch(new DeleteAgentProfileCommand($deleted->actorId));
    }
}
