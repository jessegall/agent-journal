<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\States\Commands\ClearStates\ClearStatesCommand;
use App\Engine\States\QuietStackReader;
use Domain\Core\Agents\CleanUp\FinishedAgentReader;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Clears the states of agents that nobody needs any more. One a later event is for has the roots back first.
 */
#[RunEvery(30)]
#[Queue('long'), Connection('long')]
final class FinishedAgentStateCleanup implements BusMessage, ShouldQueue
{
    /**
     * Leaves alone the states of anyone else, such as a user.
     */
    public function handle(QuietStackReader $stacks, FinishedAgentReader $agents, CommandBus $commands): void
    {
        $agentActorIds = Agent::query()->forActorIds($stacks->actorIds())->textsOf('actor_id');

        foreach ($agents->finishedAmong($agentActorIds) as $actorId) {
            $commands->dispatch(new ClearStatesCommand($actorId));
        }
    }
}
