<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\States\QuietStackCleaner;
use Domain\Core\Agents\CleanUp\FinishedAgentReader;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Clears the states of agents that nobody needs any more. One that gets a message after all has them back first.
 */
#[RunEvery(30)]
final class FinishedAgentStateCleanup implements BusMessage, ShouldQueue
{
    /**
     * Leaves alone the states of anyone else, such as a user.
     */
    public function handle(QuietStackCleaner $stacks, FinishedAgentReader $agents): void
    {
        $agentActorIds = Agent::query()->forActorIds($stacks->actorIds())->textsOf('actor_id');

        $stacks->clear($agents->finishedAmong($agentActorIds));
    }
}
