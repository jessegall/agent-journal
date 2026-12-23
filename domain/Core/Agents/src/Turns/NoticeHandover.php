<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use Closure;
use Domain\Core\Agents\Contracts\AgentsApi;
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
        private AgentsApi $agents,
        private DriverRunStore $runs,
    ) {}

    /**
     * Hands the notice to the place of its own the agent runs in, or starts a turn on it for an agent without one. An
     * agent whose turn was stopped waits for the next message, so the notice is held until then; one that was deleted
     * gets nothing.
     *
     * @param  TextNotice  $notice
     * @param  Closure(): void  $startTurn
     */
    public function handOver(TextNotice $notice, Closure $startTurn): void
    {
        if (Agent::query()->forActorId($notice->agentActorId)->doesntExist()) {
            return;
        }

        if ($this->isStopped($notice)) {
            $this->agents->holdNotice($notice);

            return;
        }

        foreach ($this->runners->claimingRunnerOf($notice->agentActorId) as $claimingRunner) {
            $claimingRunner->deliver($notice);

            return;
        }

        $startTurn();
    }

    /**
     * Whether the agent's newest turn in the inbox was stopped and none started since.
     */
    private function isStopped(TextNotice $notice): bool
    {
        return $this->runs->newestRunOf($notice->agentActorId, InboxSubject::of($notice->inboxId))
            ->filter(static fn (DriverRun $run): bool => $run->is_stop_requested)
            ->isDefined();
    }
}
