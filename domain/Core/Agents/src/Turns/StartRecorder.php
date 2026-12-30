<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Drivers\Exceptions\StartNotReady;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\SessionRunner;
use Domain\Core\Agents\Commands\RecordAgentStart\RecordAgentStartCommand;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentStart;
use Illuminate\Container\Attributes\Scoped;

/**
 * Records each step of an agent's start for an inbox at the moment it happens.
 */
#[Scoped]
final readonly class StartRecorder
{
    public function __construct(
        private CommandBus $commands,
        private SessionRunner $sessions,
        private StartCauseReader $causes,
    ) {}

    /**
     * The start goes through these steps and is at the first of them; without any, the agent has nothing to start.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  list<StartStep>  $steps
     * @return void
     */
    public function begin(string $actorId, string $inboxId, array $steps): void
    {
        if ($steps === []) {
            $this->finish($actorId, $inboxId);

            return;
        }

        $this->run($actorId, $inboxId, [$steps[0]]);
    }

    /**
     * The start waits for what is still being made. While its folder is, its image is looked at too, so both are made at
     * the same time.
     */
    public function waitFor(string $actorId, string $inboxId, StartNotReady $refusal): void
    {
        $steps = [$refusal->step()];

        if ($refusal->step()->isNot(StartStep::BuildImage)) {
            $steps = [...$steps, ...$this->imageStepOf($actorId)];
        }

        $this->run($actorId, $inboxId, $steps, $refusal->holderName());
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
        $this->endAll($actorId, StartObservation::finished());
    }

    /**
     * Each start of the agent that runs ends without an answer, as its turn ended with no worker left to answer.
     */
    public function abandonAll(string $actorId): void
    {
        $this->endAll($actorId, StartObservation::abandoned());
    }

    /**
     * The start failed at the step it was at, or before it began.
     */
    public function fail(string $actorId, string $inboxId, StartFailureData $failure): void
    {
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
     * The step of the image while it is not built yet; none once it is, or when its build is refused, which the start says
     * itself once its folder is there.
     *
     * @param  string  $actorId
     * @return list<StartStep>
     */
    private function imageStepOf(string $actorId): array
    {
        $agent = Agent::query()->forActorId($actorId)->firstOrFail();

        try {
            $this->sessions->assertImageReady($agent, $agent->driver);

            return [];
        } catch (StartNotReady $refusal) {
            return [$refusal->step()];
        } catch (DomainRefusal) {
            return [];
        }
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
     * Records the end that was seen for each start of the agent that runs.
     */
    private function endAll(string $actorId, StartObservation $observation): void
    {
        foreach ($this->runningOf($actorId) as $start) {
            $this->record($actorId, $start->inbox_id, $observation);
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
