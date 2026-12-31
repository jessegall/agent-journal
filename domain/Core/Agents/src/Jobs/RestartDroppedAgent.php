<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\Commands\RestartDroppedAgent\RestartDroppedAgentCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Turns\UsedUpAccountSwitcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Tries;

/**
 * Makes the try that is due for an agent that dropped out, on another account when its own is gone or used up.
 */
#[Tries(1)]
final class RestartDroppedAgent implements BusMessage, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $actorId) {}

    /**
     * Moves the agent off an account that cannot take it, and starts it; a move that is refused leaves it where it is.
     */
    public function handle(CommandBus $commands, UsedUpAccountSwitcher $switcher): void
    {
        foreach (Agent::query()->forActorId($this->actorId)->option() as $agent) {
            rescue(static fn () => $switcher->switchWhenUsedUp($agent->id));
        }

        $commands->dispatch(new RestartDroppedAgentCommand($this->actorId));
    }
}
