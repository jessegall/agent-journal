<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Exceptions\StartNotReady;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\AgentTurn;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\TurnQueue;
use App\Engine\States\ActorState;
use App\Engine\States\Contracts\KnownFrameReader;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use Domain\Core\Agents\Contracts\AgentRunner;
use Domain\Core\Agents\Contracts\InboxTurn;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Dto\TextNotice;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Core\Agents\States\JournalErrorsState;
use Domain\Core\Agents\Support\AgentRunnerResolver;
use Domain\Core\Agents\Support\JournalErrorTelling;
use Domain\Core\Agents\Turns\InboxTurnRunner;
use Domain\Core\Agents\Turns\StartRecorder;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Tries;
use Override;
use Psr\Log\LoggerInterface;

/**
 * Starts a turn of an agent for work that is held for it, once it runs no other turn.
 */
#[Connection(TurnQueue::CONNECTION), Tries(1)]
final readonly class StartWithNotice implements AgentTurn, BusMessage, InboxTurn, ShouldQueue
{
    /**
     * How soon to try a notice again after its folder starts being prepared.
     */
    private const int RETRY_SECONDS = 5;

    /**
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  string  $source
     * @param  bool  $isRetriedByRound  whether the next round tries again, so it puts itself in line no second time
     */
    public function __construct(
        public string $actorId,
        public string $inboxId,
        public string $source,
        public bool $isRetriedByRound = false,
    ) {}

    /**
     * Runs the turn, unless the agent was given the work in the meantime or was stopped from it, as it then waits for the
     * next message. The work itself comes with the prompt.
     */
    public function handle(
        InboxTurnRunner $runner,
        TurnQueue $turns,
        KnownFrameReader $frames,
        ActorResolver $actors,
        DriverRunStore $runs,
        Factory $queues,
        JournalErrorTelling $telling,
        AgentRunnerResolver $runners,
        StartRecorder $starts,
        LoggerInterface $log,
    ): void {
        if ($this->isStopped($runs)) {
            $starts->finishNews($this->actorId, $this->inboxId);

            return;
        }

        $run = $turns->run(
            $this->actorId,
            $this,
            $this->startWhenHeld($runner, $frames, $actors, $queues, $runners, $starts, $log, ...),
            ...);

        // An error in the turn that reports errors notifies no agent again.
        if ($this->source === JournalErrorsState::SOURCE) {
            $telling->during($run);

            return;
        }

        $run();
    }

    /**
     * Has the place the agent runs in take up the work, which starts its program again when that ended.
     *
     * @param  AgentRunner  $runner
     * @param  StartRecorder  $starts
     * @param  list<string>  $writerIds  who wrote that work; empty for the journal's own
     */
    private function handTo(AgentRunner $runner, StartRecorder $starts, array $writerIds): void
    {
        $notice = TextNotice::of($this->actorId, $this->inboxId, self::newsPrompt(), $writerIds);

        foreach ($runner->deliver($notice) as $refusal) {
            $starts->fail($this->actorId, $this->inboxId, StartFailureData::ofRefusal($refusal));

            return;
        }

        // A start of one that takes the work up ends once its program reports; a try of the round keeps why it failed.
        if ($runner->takesUp($this->actorId)) {
            if (! $this->isRetriedByRound) {
                $starts->clearFailure($this->actorId, $this->inboxId);
            }

            return;
        }

        $starts->clearFailure($this->actorId, $this->inboxId);

        $starts->finish($this->actorId, $this->inboxId);
    }

    /**
     * Runs the turn once its folder and image are ready; a refusal is logged and shown on the agent, and keeps the
     * notice for the next round.
     */
    private function start(
        InboxTurnRunner $runner,
        Factory $queues,
        StartRecorder $starts,
        LoggerInterface $log,
    ): void {
        try {
            if ($runner->hasFailedStart($this->actorId, $this->inboxId)) {
                $runner->prepareAgain($this->actorId);
            }

            $settings = $runner->settingsOf($this->actorId, $this->inboxId);
        } catch (StartNotReady $refusal) {
            $log->info("An agent's start waits: {$refusal->getMessage()}", ['agent' => $this->actorId]);

            $runner->waitFor($this->actorId, $this->inboxId, $refusal);

            if (! $this->isRetriedByRound && $refusal->secondsUntilReady()->isDefined()) {
                $queue = $queues->connection(TurnQueue::CONNECTION);

                $queue->later(self::RETRY_SECONDS, $this);
            }

            return;
        } catch (DomainRefusal $refusal) {
            $log->warning("An agent could not be started: {$refusal->getMessage()}", [
                'agent' => $this->actorId,
                RecordSystemLogEntryData::COULD_NOT_WORK => true,
            ]);

            $starts->fail($this->actorId, $this->inboxId, StartFailureData::ofRefusal($refusal));

            return;
        }

        $starts->clearFailure($this->actorId, $this->inboxId);

        $runner->run($this->actorId, $this->inboxId, $settings, self::newsPrompt(), []);
    }

    /**
     * Whether someone ended the agent's work by stopping its last turn in the inbox.
     */
    private function isStopped(DriverRunStore $runs): bool
    {
        $filters = InboxSubject::runsOf($this->actorId, $this->inboxId);

        return $runs->findFirst($filters)
            ->filter(static fn (DriverRunContract $run): bool => $run->waitsForMessage())
            ->isDefined();
    }

    /**
     * Whether the state still holds the work and a turn may start for it.
     */
    private function isHeldIn(ActorState $state): bool
    {
        return $state instanceof HeldNoticesState && $state->startsFor($this->source);
    }

    /**
     * Whether the agent was deleted since the job was made.
     */
    private function isAgentGone(): bool
    {
        return Agent::query()->forActorId($this->actorId)->doesntExist();
    }

    /**
     * Starts the agent in its turn, when a notice is still held for it and it is still there.
     */
    private function startWhenHeld(
        InboxTurnRunner $runner,
        KnownFrameReader $frames,
        ActorResolver $actors,
        Factory $queues,
        AgentRunnerResolver $runners,
        StartRecorder $starts,
        LoggerInterface $log,
    ): void {
        $states = $frames->statesLike($actors->actorOf($this->actorId), HeldNoticesState::class);

        if (! array_any($states, $this->isHeldIn(...)) || $this->isAgentGone()) {
            $starts->finishNews($this->actorId, $this->inboxId);

            return;
        }

        foreach ($runners->claimingRunnerOf($this->actorId) as $claimingRunner) {
            $this->handTo($claimingRunner, $starts, self::writerIdsOf($states));

            return;
        }

        $this->start($runner, $queues, $starts, $log);
    }

    /**
     * Who wrote the work the states start the agent for; empty when one of it is the journal's own.
     *
     * @param  list<ActorState>  $states
     * @return list<string>
     */
    private static function writerIdsOf(array $states): array
    {
        $writerIds = [];

        foreach ($states as $state) {
            if ($state instanceof HeldNoticesState) {
                $writerIds = [...$writerIds, ...$state->startingWriterIds()];
            }
        }

        return $writerIds;
    }

    /**
     * The words that have the agent read the news that waits for it.
     */
    private static function newsPrompt(): string
    {
        return __('agents.prompts.news_waiting');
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
