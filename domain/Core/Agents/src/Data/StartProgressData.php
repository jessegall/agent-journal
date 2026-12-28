<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\StartStep;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartStepStatus;

/**
 * One step of an agent's start: how far it is, and since when.
 */
final class StartProgressData extends JournalData
{
    public function __construct(
        public readonly StartStep $step,
        public readonly StartStepStatus $status,
        public readonly CarbonImmutable $changedAt,
    ) {}

    /**
     * The step that has the status from now on.
     */
    public static function startingNow(StartStep $step, StartStepStatus $status): self
    {
        return new self($step, $status, CarbonImmutable::now());
    }

    /**
     * The step moved to the status; one that has it already keeps since when.
     */
    public function movedTo(StartStepStatus $status): self
    {
        if ($this->status->is($status)) {
            return $this;
        }

        return self::startingNow($this->step, $status);
    }

    /**
     * Whether the agent runs by now and reads its prompt.
     */
    public function isReadingPrompt(): bool
    {
        return $this->isRunningAt(StartStep::ReadPrompt);
    }

    /**
     * Whether it is this step, and runs now.
     */
    public function isRunningAt(StartStep $step): bool
    {
        return $this->step->is($step) && $this->status->is(StartStepStatus::Running);
    }

    /**
     * What the start is doing now or the step at which it failed.
     *
     * @param  AgentStartStatus  $status
     * @param  list<self>  $steps
     * @return string
     */
    public static function lineOf(AgentStartStatus $status, array $steps): string
    {
        if ($status->is(AgentStartStatus::Finished)) {
            return __('agents.starts.ready');
        }

        $step = self::stepOf($status, $steps);

        if ($status->is(AgentStartStatus::Failed)) {
            return __("agents.starts.failed.{$step->value}");
        }

        return __("agents.starts.doing.{$step->value}");
    }

    /**
     * The step the start is at or failed at; that of its program while no step says so.
     *
     * @param  AgentStartStatus  $status
     * @param  list<self>  $steps
     * @return StartStep
     */
    public static function stepOf(AgentStartStatus $status, array $steps): StartStep
    {
        $stepStatus = $status->is(AgentStartStatus::Failed) ? StartStepStatus::Failed : StartStepStatus::Running;
        $matching = array_filter($steps, static fn (self $step): bool => $step->status->is($stepStatus));

        return array_last($matching)->step ?? StartStep::StartDriver;
    }
}
