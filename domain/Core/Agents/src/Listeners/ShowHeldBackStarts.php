<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Sessions\Events\TurnsHeldBack;
use App\Engine\Sessions\TurnLock;
use App\Engine\Sessions\TurnOrder;
use Domain\Core\Agents\Contracts\InboxTurn;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Support\AgentRunnerResolver;
use Domain\Core\Agents\Turns\StartRecorder;

/**
 * Has each turn that no worker took say in its chat that it waits for a free place, so none stands there without a word:
 * one on a message, and one on news such as the end of a process.
 */
final readonly class ShowHeldBackStarts
{
    public function __construct(
        private StartRecorder $starts,
        private TurnLock $lock,
        private AgentRunnerResolver $runners,
        private TurnOrder $order,
    ) {}

    /**
     * Leaves out the start of an agent that runs in a place of its own, which stands in no line.
     */
    public function handle(TurnsHeldBack $held): void
    {
        foreach (AgentStart::query()->withStatus(AgentStartStatus::Running)->inPartsById() as $start) {
            if ($this->isStill($start) && $this->runners->claimingRunnerOf($start->actor_id)->isEmpty()) {
                $this->starts->waitForPlace($start->actor_id, $start->inbox_id);
            }
        }

        foreach ($this->order->lastOf($held->count) as $turn) {
            if ($turn instanceof InboxTurn && $this->isUnseen($turn)) {
                $this->starts->waitForPlace($turn->actorId, $turn->inboxId);
            }
        }
    }

    /**
     * Whether the turn waits for a free place and its chat does not say so yet. One whose agent is at work waits for that
     * agent.
     */
    private function isUnseen(InboxTurn $turn): bool
    {
        return $this->starts->secondsWaited($turn->actorId, $turn->inboxId, StartStep::WaitForPlace)->isEmpty()
            && ! $this->lock->isTaken($turn->actorId)
            && $this->runners->claimingRunnerOf($turn->actorId)->isEmpty();
    }

    /**
     * Whether no step of the start runs and no turn of its agent does.
     */
    private function isStill(AgentStart $start): bool
    {
        return $start->stepsThatAre(StartStepStatus::Running) === [] && ! $this->lock->isTaken($start->actor_id);
    }
}
