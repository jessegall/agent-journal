<?php

declare(strict_types=1);

namespace Domain\Delegation\Jobs;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;

/**
 * Gives an agent's stack the work of starting a child agent.
 */
final readonly class RequestChildStart implements Job
{
    public function __construct(
        public string $actorId,
        public string $inboxId,
        public string $requestId,
        public int $version,
    ) {}

    /**
     * Delivers the request once the chosen agent has its root states.
     */
    public function handle(CommandBus $commands, CurrentActor $current): void
    {
        $roots = new PushRootStatesCommand($this->actorId);
        $event = new ListenEventCommand($this->actorId, $this);

        $commands->dispatch($roots);

        $current->actingAs($this->actorId, static fn () => $commands->dispatch($event));
    }
}
