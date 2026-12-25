<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\CleanUp\Events\AgentCopyMeasured;
use Domain\Core\Agents\Commands\RecordCopySize\RecordCopySizeCommand;
use Domain\Core\Agents\Models\Agent;

/**
 * Keeps how much room the copy of an agent takes, when the place it stands in was measured.
 */
final readonly class RecordCopySize
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Dispatches the size for the agent; one that was deleted has none any more.
     */
    public function handle(AgentCopyMeasured $event): void
    {
        foreach (Agent::query()->forActorId($event->actorId)->option() as $agent) {
            $this->commands->dispatch(new RecordCopySizeCommand($agent->id, $event->bytes));
        }
    }
}
