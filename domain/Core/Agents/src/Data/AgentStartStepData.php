<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\Option;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartStepStatus;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One step of an agent's start as its chat shows it.
 */
#[TypeScript]
final class AgentStartStepData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  StartStepStatus  $status
     * @param  Option<int>  $secondsRunning  how long it runs; none for a step that does not run
     * @param  Option<string>  $duration  how long it usually takes, for one that takes minutes
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly StartStepStatus $status,
        public readonly Option $secondsRunning,
        public readonly Option $duration,
    ) {}

    /**
     * The step of the agent with this name.
     */
    public static function fromProgress(StartProgressData $progress, string $name): self
    {
        $isRunning = $progress->status->is(StartStepStatus::Running);
        $isLong = $progress->step->is(StartStep::BuildImage);

        $seconds = Option::when($isRunning, static fn (): int => (int) $progress->changedAt->diffInSeconds());
        $duration = Option::when($isLong, static fn (): string => __('agents.starts.few_minutes'));

        return new self(
            $progress->step->value,
            __("agents.starts.steps.{$progress->step->value}", ['name' => $name]),
            $progress->status,
            $seconds,
            $duration,
        );
    }

    /**
     * What the start is doing now or the step at which it failed.
     *
     * @param  AgentStartStatus  $status
     * @param  list<StartProgressData>  $steps
     * @return string
     */
    public static function lineOf(AgentStartStatus $status, array $steps): string
    {
        if ($status->is(AgentStartStatus::Finished)) {
            return __('agents.starts.ready');
        }

        $stepStatus = $status->is(AgentStartStatus::Failed) ? StartStepStatus::Failed : StartStepStatus::Running;
        $matching = array_filter($steps, static fn (StartProgressData $step): bool => $step->status->is($stepStatus));
        $step = array_last($matching)?->step ?? StartStep::StartDriver;

        if ($status->is(AgentStartStatus::Failed)) {
            return __("agents.starts.failed.{$step->value}");
        }

        return __("agents.starts.doing.{$step->value}");
    }
}
