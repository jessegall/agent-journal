<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Core\Agents\Dto\TextNotice;
use Domain\Core\Agents\Events\AgentWorkArrived;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentRunnerResolver;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Takes a notice to where its agent runs.
 */
final readonly class NoticeHandover
{
    public function __construct(
        private AgentRunnerResolver $runners,
        private Dispatcher $events,
        private DriverRunStore $runs,
    ) {}

    /**
     * Hands the notice to the place of its own the agent runs in, and gives whether that is all; an agent without one
     * still needs a turn. An agent whose turn was stopped waits for the next message, so the notice is held until then;
     * one that was deleted gets nothing.
     */
    public function handOver(TextNotice $notice): bool
    {
        if (Agent::query()->forActorId($notice->agentActorId)->doesntExist()) {
            return true;
        }

        if ($this->isStopped($notice)) {
            $this->events->dispatch(AgentWorkArrived::ofNotice($notice));

            return true;
        }

        return $this->deliver($notice);
    }

    /**
     * Gives the notice to the place the agent runs in, and gives whether it has one.
     */
    private function deliver(TextNotice $notice): bool
    {
        foreach ($this->runners->claimingRunnerOf($notice->agentActorId) as $claimingRunner) {
            $this->events->dispatch(AgentWorkArrived::ofNotice($notice));

            $claimingRunner->deliver($notice);

            return true;
        }

        return false;
    }

    /**
     * Whether the agent's newest turn in the inbox was stopped and none started since.
     */
    private function isStopped(TextNotice $notice): bool
    {
        $filters = InboxSubject::runsOf($notice->agentActorId, $notice->inboxId);

        return $this->runs->findFirst($filters)
            ->filter(static fn (DriverRunContract $run): bool => $run->isStopRequested)
            ->isDefined();
    }
}
