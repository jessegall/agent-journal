<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Domains\ActorIds;
use Carbon\CarbonInterface;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Models\TerminalChat;

/**
 * Notes which agents below an agent were cut off with its program, so they go on when it does.
 */
final readonly class StoppedAlongNoter
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * Notes the agent of the run when its program ended during a turn after that of the one that started it did, as a
     * machine that shuts down ends them in no order.
     */
    public function noteCutOff(string $runId): void
    {
        foreach (TerminalChat::query()->forRun($runId)->option() as $chat) {
            foreach ($chat->parent_actor_id as $parentActorId) {
                $isParentHere = TerminalChat::query()->forAgent($parentActorId)->connected()->exists();

                if ($isParentHere || $chat->worksOnMachine() || ! $chat->driverRun->hasUnfinishedTurn()) {
                    return;
                }

                $this->agents->noteStoppedWith($parentActorId, [$chat->agent_actor_id]);
            }
        }
    }

    /**
     * Those whose turn has not finished, in a program that ended since that of the actor started. One whose program still
     * runs goes on by itself, and a machine's own worker keeps running its agents.
     */
    public function noteEndedWith(string $actorId, CarbonInterface $since): void
    {
        $below = $this->agents->findMany(AgentFilters::below($actorId), new ActorIds(inIdOrder: true));

        if ($below === []) {
            return;
        }

        $ended = TerminalChat::query()->forAgents($below)->runningSince($since)->with('driverRun')->get()
            ->filter(static fn (TerminalChat $chat): bool => ! $chat->worksOnMachine()
                && $chat->isStoppedAt(now())
                && $chat->driverRun->hasUnfinishedTurn())
            ->pluck('agent_actor_id')
            ->unique()
            ->values()
            ->all();

        if ($ended !== []) {
            $this->agents->noteStoppedWith($actorId, $ended);
        }
    }
}
