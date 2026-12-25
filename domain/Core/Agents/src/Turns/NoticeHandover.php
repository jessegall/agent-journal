<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Dto\TextNotice;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentRunnerResolver;

/**
 * Takes a notice to where its agent runs.
 */
final readonly class NoticeHandover
{
    public function __construct(
        private AgentRunnerResolver $runners,
        private CommandBus $commands,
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
            $data = HoldAgentNoticeData::ofNotice($notice);

            $this->commands->dispatch(new HoldAgentNoticeCommand($notice->actorId(), $data));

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
        $filters = DriverRunFilters::byActors($notice->agentActorId)->forSubjects(InboxSubject::of($notice->inboxId));

        return $this->runs->findFirst($filters)
            ->filter(static fn (DriverRunContract $run): bool => $run->isStopRequested)
            ->isDefined();
    }
}
