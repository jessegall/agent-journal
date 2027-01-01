<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Exceptions\CommandsStillRunning;
use App\Engine\Drivers\Exceptions\StartNotReady;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\AgentTurn;
use App\Engine\Sessions\TurnQueue;
use Domain\Core\Agents\Contracts\InboxTurn;
use Domain\Core\Agents\Dto\TextNotice;
use Domain\Core\Agents\Events\AgentWorkArrived;
use Domain\Core\Agents\Jobs\Concerns\ReadsOlderNotices;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\OutsideHoldReader;
use Domain\Core\Agents\Support\ProcessEndNews;
use Domain\Core\Agents\Turns\InboxTurnRunner;
use Domain\Core\Agents\Turns\NoticeHandover;
use Domain\Core\Agents\Turns\StartRecorder;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\MaxExceptions;
use Illuminate\Queue\Attributes\Tries;
use Override;

/**
 * Starts a new turn for an agent on a notice, in the inbox the notice is about. It runs again when its worker was lost,
 * and never after an error.
 */
#[Connection(TurnQueue::CONNECTION), Tries(3), MaxExceptions(1)]
final readonly class ReplyToNotice implements AgentTurn, BusMessage, InboxTurn, ShouldQueue
{
    use ReadsOlderNotices;

    /**
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  string  $notice
     * @param  list<string>  $writerIds  who wrote the news; empty for the journal's own
     * @param  Option<string>  $source  what the notice is about, for one that is held until the agent is shown it
     */
    public function __construct(
        public string $actorId,
        public string $inboxId,
        public string $notice,
        public array $writerIds = [],
        public Option $source = new None(),
    ) {}

    /**
     * Runs the agent's turn on the notice and writes its reply in the inbox, unless the agent was stopped, deleted,
     * moved to a place of its own or shown what the notice says while the turn waited in line.
     */
    public function handle(
        InboxTurnRunner $runner,
        TurnQueue $turns,
        Dispatcher $events,
        NoticeHandover $handover,
        StartRecorder $starts,
        OutsideHoldReader $holds,
        ProcessEndNews $ends,
    ): void {
        if ($this->source->filterNot($ends->isHeld($this->actorId, ?))->isDefined()) {
            $starts->finishNews($this->actorId, $this->inboxId);

            return;
        }

        $notice = TextNotice::of($this->actorId, $this->inboxId, $this->notice, $this->writerIds, $this->source);

        if ($handover->handOver($notice)) {
            $starts->finishNews($this->actorId, $this->inboxId);

            return;
        }

        $turns->run($this->actorId, $this, fn () => $this->reply($runner, $events, $starts, $holds, $notice));
    }

    /**
     * Runs the turn on the notice, unless the agent was deleted since; a turn that is refused for good writes only the
     * refusal. While its own commands, its folder or its image keep the agent from starting, the notice is held for the
     * turn that starts once they are out of the way.
     */
    private function reply(
        InboxTurnRunner $runner,
        Dispatcher $events,
        StartRecorder $starts,
        OutsideHoldReader $holds,
        TextNotice $notice,
    ): void {
        if (Agent::query()->forActorId($this->actorId)->doesntExist()) {
            return;
        }

        // Unattended work waits while words from outside hold the agent; the notice comes with a later turn.
        if ($holds->keepsNews($this->actorId)) {
            $starts->finishNews($this->actorId, $this->inboxId);

            $events->dispatch(AgentWorkArrived::ofNotice($notice));

            return;
        }

        try {
            $settings = $runner->settingsOf($this->actorId, $this->inboxId);
        } catch (CommandsStillRunning) {
            $starts->finishNews($this->actorId, $this->inboxId);

            $events->dispatch(AgentWorkArrived::ofNotice($notice));

            return;
        } catch (StartNotReady $refusal) {
            $runner->waitFor($this->actorId, $this->inboxId, $refusal);

            $events->dispatch(AgentWorkArrived::ofNotice($notice, startsAgent: true));

            return;
        } catch (DomainRefusal $refusal) {
            $runner->refuse($this->actorId, $this->inboxId, $refusal);

            return;
        }

        $runner->run($this->actorId, $this->inboxId, $settings, $this->notice, []);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function turnActorId(): Option
    {
        return new Some($this->actorId);
    }
}
