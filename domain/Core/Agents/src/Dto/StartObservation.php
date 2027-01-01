<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Data\AgentWaitData;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Data\StartProgressData;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartCause;
use Domain\Core\Agents\Enums\StartStepStatus;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What was seen of an agent's start: that it is to come, the steps that run now, or that it finished or failed.
 */
final class StartObservation extends JournalDto
{
    /**
     * @param  AgentStartStatus  $status
     * @param  list<StartStep>  $steps  the steps that run now, or those that failed
     * @param  StartCause  $cause
     * @param  Option<StartFailureData>  $failure
     * @param  Option<string>  $holderName  who works in the folder the start waits for
     * @param  Option<AgentWaitData>  $providerWait  why the provider keeps it waiting
     */
    private function __construct(
        public readonly AgentStartStatus $status,
        #[Present]
        public readonly array $steps,
        public readonly StartCause $cause = StartCause::Again,
        public readonly Option $failure = new None(),
        public readonly Option $holderName = new None(),
        public readonly Option $providerWait = new None(),
    ) {}

    /**
     * The first start is to come: none of its steps runs yet.
     */
    public static function expected(): self
    {
        return new self(AgentStartStatus::Running, [], StartCause::First);
    }

    /**
     * The start is at these steps now.
     *
     * @param  list<StartStep>  $steps
     * @param  StartCause  $cause
     * @param  Option<string>  $holderName
     * @return self
     */
    public static function running(
        array $steps,
        StartCause $cause = StartCause::Again,
        Option $holderName = new None(),
    ): self {
        return new self(AgentStartStatus::Running, $steps, $cause, holderName: $holderName);
    }

    /**
     * The agent waits for the answer of its provider.
     */
    public static function waitingForProvider(AgentWaitData $wait): self
    {
        return new self(
            AgentStartStatus::Running,
            [StartStep::WaitForProvider],
            providerWait: new Some($wait),
        );
    }

    /**
     * The agent began to answer.
     */
    public static function finished(): self
    {
        return new self(AgentStartStatus::Finished, []);
    }

    /**
     * The turn ended without the agent answering, and no worker is left to say how the start went.
     */
    public static function abandoned(): self
    {
        return new self(AgentStartStatus::Abandoned, []);
    }

    /**
     * The start stopped at the steps that ran.
     *
     * @param  StartFailureData  $failure
     * @param  list<StartStep>  $steps
     * @param  StartCause  $cause
     * @return self
     */
    public static function failed(StartFailureData $failure, array $steps, StartCause $cause = StartCause::Again): self
    {
        return new self(AgentStartStatus::Failed, $steps, $cause, new Some($failure));
    }

    /**
     * The steps of the start after this was seen, in their order: those known before, and for a new start what it still
     * goes through.
     *
     * @param  list<StartProgressData>  $before
     * @return list<StartProgressData>
     */
    public function stepsAfter(array $before): array
    {
        $steps = [];

        foreach (StartStep::cases() as $step) {
            $known = array_find($before, static fn (StartProgressData $progress): bool => $progress->step->is($step));

            $progress = Option::fromValue($known)->orElse(
                Option::when($this->includes($step), self::waitingStep($step, ...)),
            );

            foreach ($progress as $found) {
                $holderName = $this->holderName->filter(
                    static fn (): bool => $step->isOneOf(StartStep::WaitForFolder, StartStep::WaitForMachine),
                );

                $providerWait = $this->providerWait->filter(static fn (): bool => $step->is(StartStep::WaitForProvider));

                if ($step->is(StartStep::WaitForMachine)) {
                    $holderName = $holderName->orElse($found->holderName);
                }

                $steps[] = $found->movedTo($this->statusOf($found))->heldBy($holderName)->keptBy($providerWait);
            }
        }

        return $steps;
    }

    /**
     * Whether a new start seen this way goes through the step: it runs now, or comes after the ones that do.
     */
    private function includes(StartStep $step): bool
    {
        if (in_array($step, $this->steps, true)) {
            return true;
        }

        // An agent on a machine of its user runs in no container.
        if ($step->is(StartStep::MakeContainer) && in_array(StartStep::WaitForMachine, $this->steps, true)) {
            return false;
        }

        return ! $step->isPreparation() && ! $this->isPast($step);
    }

    /**
     * How far the step is now. A step before the ones that run is done, and so is a preparation that runs no more; one
     * that still ran when another failed has to run again.
     */
    private function statusOf(StartProgressData $progress): StartStepStatus
    {
        $isCurrent = in_array($progress->step, $this->steps, true);

        return match (true) {
            $isCurrent => $this->failure->isDefined() ? StartStepStatus::Failed : StartStepStatus::Running,
            $this->hasStopped($progress) => StartStepStatus::Waiting,
            $this->isPast($progress->step), $progress->step->isPreparation() => StartStepStatus::Done,
            default => StartStepStatus::Waiting,
        };
    }

    /**
     * Whether the step ran until another one failed; never the wait for a machine, which is over once a later step is at.
     */
    private function hasStopped(StartProgressData $progress): bool
    {
        return $this->status->is(AgentStartStatus::Failed)
            && $progress->status->is(StartStepStatus::Running)
            && $progress->step->isNot(StartStep::WaitForMachine);
    }

    /**
     * Whether every step that runs now comes after the step. Without one that runs, only a finished start is past it.
     */
    private function isPast(StartStep $step): bool
    {
        if ($this->steps === []) {
            return $this->status->is(AgentStartStatus::Finished);
        }

        return array_all($this->steps, static fn (StartStep $current): bool => $current->comesAfter($step));
    }

    /**
     * The step before it began.
     */
    private static function waitingStep(StartStep $step): StartProgressData
    {
        return StartProgressData::startingNow($step, StartStepStatus::Waiting);
    }
}
