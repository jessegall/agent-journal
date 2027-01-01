<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Drivers\Exceptions\StartNotReady;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\Commands\RecordAgentStart\RecordAgentStartCommand;
use Domain\Core\Agents\Data\AgentWaitData;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Exceptions\AgentGone;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Support\WaitingMessageReader;
use Illuminate\Container\Attributes\Scoped;

/**
 * Records each step of an agent's start for an inbox at the moment it happens.
 */
#[Scoped]
final readonly class StartRecorder
{
    public function __construct(
        private CommandBus $commands,
        private StartCauseReader $causes,
        private DriverRunStore $runs,
        private WaitingMessageReader $waiting,
    ) {}

    /**
     * The start goes through these steps and is at the first of them; without any, a running one goes on as it is.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  list<StartStep>  $steps
     * @return void
     */
    public function begin(string $actorId, string $inboxId, array $steps): void
    {
        if ($steps === []) {
            return;
        }

        $this->run($actorId, $inboxId, [$steps[0]]);
    }

    /**
     * The start waits for a free place to run, as every place is taken.
     */
    public function waitForPlace(string $actorId, string $inboxId): void
    {
        $this->run($actorId, $inboxId, [StartStep::WaitForPlace]);
    }

    /**
     * The start waits for what is still being made.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  StartNotReady  $refusal
     * @param  list<StartStep>  $beside  the steps that run at the same time
     * @return void
     */
    public function waitFor(string $actorId, string $inboxId, StartNotReady $refusal, array $beside = []): void
    {
        $this->run($actorId, $inboxId, [$refusal->step(), ...$beside], $refusal->holderName());
    }

    /**
     * The turn of the agent waits for the answer of its provider, also one that had nothing to start.
     */
    public function waitForProvider(string $actorId, string $inboxId, AgentWaitData $wait): void
    {
        $this->record($actorId, $inboxId, StartObservation::waitingForProvider($wait));
    }

    /**
     * How long the start waits at the step by now; none while it is not there.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  StartStep  $step
     * @return Option<int>
     */
    public function secondsWaited(string $actorId, string $inboxId, StartStep $step): Option
    {
        return AgentStart::query()
            ->forActorId($actorId)
            ->inInbox($inboxId)
            ->withStatus(AgentStartStatus::Running)
            ->option()
            ->flatMap(static fn (AgentStart $start): Option => $start->secondsAt($step));
    }

    /**
     * The agent's start, when it has one that runs, is at the step now.
     */
    public function reach(string $actorId, StartStep $step): void
    {
        foreach ($this->runningOf($actorId) as $start) {
            $this->run($actorId, $start->inbox_id, [$step]);
        }
    }

    /**
     * The agent answers, or its turn ended.
     */
    public function finish(string $actorId, string $inboxId): void
    {
        $isRunning = AgentStart::query()
            ->forActorId($actorId)
            ->inInbox($inboxId)
            ->withStatus(AgentStartStatus::Running)
            ->exists();

        if ($isRunning) {
            $this->record($actorId, $inboxId, StartObservation::finished());
        }
    }

    /**
     * News for the agent needs no start of its own; one that waits for its folder or its image goes on waiting while a
     * message needs it.
     */
    public function finishNews(string $actorId, string $inboxId): void
    {
        $isNeeded = AgentStart::query()
            ->forActorId($actorId)
            ->inInbox($inboxId)
            ->withStatus(AgentStartStatus::Running)
            ->option()
            ->filter(static fn (AgentStart $start): bool => $start->isWaiting())
            ->filter(fn (): bool => $this->waiting->isAnyUnreadIn($inboxId, $actorId))
            ->isDefined();

        if (! $isNeeded) {
            $this->finish($actorId, $inboxId);
        }
    }

    /**
     * Takes away the failure of an earlier start for the inbox, as the agent was started since.
     */
    public function clearFailure(string $actorId, string $inboxId): void
    {
        $hasFailed = AgentStart::query()
            ->forActorId($actorId)
            ->inInbox($inboxId)
            ->withStatus(AgentStartStatus::Failed)
            ->exists();

        if ($hasFailed) {
            $this->record($actorId, $inboxId, StartObservation::finished());
        }
    }

    /**
     * Each start of the agent that runs has come to its answer.
     */
    public function finishAll(string $actorId): void
    {
        $this->end($this->runningOf($actorId), StartObservation::finished());
    }

    /**
     * Each start of the agent that runs ends without an answer, unless another run of the agent goes on with it, as when
     * a machine takes a start.
     */
    public function abandonAll(string $actorId): void
    {
        $starts = $this->runningOf($actorId);

        if ($starts === [] || $this->runs->exists(DriverRunFilters::byActors($actorId)->open())) {
            return;
        }

        $this->end($starts, StartObservation::abandoned());
    }

    /**
     * The start failed at the step it was at, or before it began.
     */
    public function fail(string $actorId, string $inboxId, StartFailureData $failure): void
    {
        if ($this->hasFailedWith($actorId, $inboxId, $failure)) {
            return;
        }

        $steps = AgentStart::query()
            ->forActorId($actorId)
            ->inInbox($inboxId)
            ->withStatus(AgentStartStatus::Running)
            ->option()
            ->map(static fn (AgentStart $start): array => $start->stepsThatAre(StartStepStatus::Running))
            ->filter(static fn (array $running): bool => $running !== [])
            ->getOrElse([StartStep::StartDriver]);

        $cause = $this->causes->causeOf($actorId, $inboxId, $steps);

        $this->record($actorId, $inboxId, StartObservation::failed($failure, $steps, $cause));
    }

    /**
     * Refuses to go on once the start has failed, as when it was ended for taking too long.
     */
    public function assertNotEnded(string $actorId, string $inboxId): void
    {
        $hasFailed = AgentStart::query()
            ->forActorId($actorId)
            ->inInbox($inboxId)
            ->withStatus(AgentStartStatus::Failed)
            ->exists();

        if ($hasFailed) {
            throw AgentGone::startEnded();
        }
    }

    /**
     * Whether the agent's start for the inbox failed for this reason already, so its failed step stays.
     */
    private function hasFailedWith(string $actorId, string $inboxId, StartFailureData $failure): bool
    {
        return AgentStart::query()
            ->forActorId($actorId)
            ->inInbox($inboxId)
            ->withStatus(AgentStartStatus::Failed)
            ->option()
            ->flatMap(static fn (AgentStart $start): Option => $start->failure)
            ->filter($failure->hasSameReason(...))
            ->isDefined();
    }

    /**
     * The starts of the agent that run now.
     *
     * @param  string  $actorId
     * @return list<AgentStart>
     */
    private function runningOf(string $actorId): array
    {
        return AgentStart::query()->forActorId($actorId)->withStatus(AgentStartStatus::Running)->get()->values()->all();
    }

    /**
     * Records the end that was seen for each of the starts.
     *
     * @param  list<AgentStart>  $starts
     * @param  StartObservation  $observation
     * @return void
     */
    private function end(array $starts, StartObservation $observation): void
    {
        foreach ($starts as $start) {
            $this->record($start->actor_id, $start->inbox_id, $observation);
        }
    }

    /**
     * Records the steps that run now, and who works in the folder they wait for.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  list<StartStep>  $steps
     * @param  Option<string>  $holderName
     * @return void
     */
    private function run(string $actorId, string $inboxId, array $steps, Option $holderName = new None()): void
    {
        $cause = $this->causes->causeOf($actorId, $inboxId, $steps);

        $this->record($actorId, $inboxId, StartObservation::running($steps, $cause, $holderName));
    }

    /**
     * Has the agent record what was seen of its start.
     */
    private function record(string $actorId, string $inboxId, StartObservation $observation): void
    {
        $this->commands->dispatch(new RecordAgentStartCommand($actorId, $inboxId, $observation));
    }
}
