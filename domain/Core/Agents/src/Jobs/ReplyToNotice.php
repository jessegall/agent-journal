<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Exceptions\CommandsStillRunning;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\TurnQueue;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\TextNotice;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentRunnerResolver;
use Domain\Core\Agents\Turns\InboxTurnRunner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Tries;

/**
 * Starts a new turn for an agent on a notice, in the inbox the notice is about.
 */
#[Connection(TurnQueue::CONNECTION), Tries(1)]
final readonly class ReplyToNotice implements BusMessage, ShouldQueue
{
    public function __construct(public string $actorId, public string $inboxId, public string $notice) {}

    /**
     * Runs the agent's turn on the notice and writes its reply in the inbox; an agent that runs in a place of its own
     * gets the notice there instead, and one that was deleted gets nothing. An agent whose turn was stopped waits for the
     * next message, so the notice is held until then.
     */
    public function handle(
        InboxTurnRunner $runner,
        TurnQueue $turns,
        AgentRunnerResolver $runners,
        AgentsApi $agents,
        DriverRunStore $runs,
    ): void {
        if ($this->isAgentGone()) {
            return;
        }

        if ($this->isStopped($runs)) {
            $agents->holdNotice(TextNotice::of($this->actorId, $this->inboxId, $this->notice));

            return;
        }

        foreach ($runners->claimingRunnerOf($this->actorId) as $claimingRunner) {
            $claimingRunner->deliver(TextNotice::of($this->actorId, $this->inboxId, $this->notice));

            return;
        }

        $turns->run($this->actorId, $this, fn () => $this->reply($runner, $agents));
    }

    /**
     * Runs the turn on the notice, unless the agent was deleted since; a turn its folder refuses writes only the refusal. While commands of the agent keep it
     * from starting, the notice is held: it comes with the turn that starts once the last of them ended.
     */
    private function reply(InboxTurnRunner $runner, AgentsApi $agents): void
    {
        if ($this->isAgentGone()) {
            return;
        }

        try {
            $settings = $runner->settingsOf($this->actorId, $this->inboxId);
        } catch (CommandsStillRunning) {
            $agents->holdNotice(TextNotice::of($this->actorId, $this->inboxId, $this->notice));

            return;
        } catch (DomainRefusal $refusal) {
            $runner->refuse($this->actorId, $this->inboxId, $refusal);

            return;
        }

        $runner->run($this->actorId, $this->inboxId, $settings, $this->notice, []);
    }

    /**
     * Whether the agent was deleted since the job was made.
     */
    private function isAgentGone(): bool
    {
        return Agent::query()->forActorId($this->actorId)->doesntExist();
    }

    /**
     * Whether the agent's newest turn in the inbox was stopped and none started since.
     */
    private function isStopped(DriverRunStore $runs): bool
    {
        return $runs->newestRunOf($this->actorId, InboxSubject::of($this->inboxId))
            ->filter(static fn (DriverRun $run): bool => $run->is_stop_requested)
            ->isDefined();
    }
}
