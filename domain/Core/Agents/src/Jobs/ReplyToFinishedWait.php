<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\AgentRunnerResolver;
use App\Engine\Sessions\TurnQueue;
use Domain\Core\Agents\Dto\FinishedWaitNotice;
use Domain\Core\Agents\Turns\InboxTurnRunner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Tries;

/**
 * Starts a new turn for an agent whose awaited command ended, in the inbox it worked in when it began to wait.
 */
#[Connection(TurnQueue::CONNECTION), Tries(1)]
final readonly class ReplyToFinishedWait implements BusMessage, ShouldQueue
{
    public function __construct(public string $actorId, public string $inboxId, public string $notice) {}

    /**
     * Runs the agent's turn on the notice and writes its reply in the inbox; an agent that runs in a place of its own
     * gets the notice there instead.
     */
    public function handle(InboxTurnRunner $runner, TurnQueue $turns, AgentRunnerResolver $runners): void
    {
        foreach ($runners->claimingRunnerOf($this->actorId) as $claimingRunner) {
            $claimingRunner->deliver(FinishedWaitNotice::of($this->actorId, $this->inboxId, $this->notice));

            return;
        }

        $turns->run($this->actorId, $this, fn () => $this->reply($runner));
    }

    /**
     * Runs the turn on the notice; a turn its folder refuses writes only the refusal.
     */
    private function reply(InboxTurnRunner $runner): void
    {
        try {
            $settings = $runner->settingsOf($this->actorId, $this->inboxId);
        } catch (DomainRefusal $refusal) {
            $runner->refuse($this->inboxId, $refusal);

            return;
        }

        $runner->run($this->actorId, $this->inboxId, $settings, $this->notice, []);
    }
}
