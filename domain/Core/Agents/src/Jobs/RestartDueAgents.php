<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Core\Agents\Models\AgentRestart;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Makes each try that is due and was lost with its line, such as by a restart of the journal.
 */
#[RunEvery(1)]
final class RestartDueAgents implements BusMessage, ShouldQueue
{
    /**
     * How many are put in line at once; the rest come a minute later.
     */
    private const int MOST_AGENTS = 20;

    /**
     * One look on an index for the tries that are due.
     */
    public function handle(Dispatcher $jobs): void
    {
        foreach (AgentRestart::query()->due()->limit(self::MOST_AGENTS)->textsOf('actor_id') as $actorId) {
            $jobs->dispatch(new RestartDroppedAgent($actorId));
        }
    }
}
