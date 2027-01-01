<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\Option;
use Domain\Core\Agents\Data\StartProgressData;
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

        $machine = StartProgressData::machineAmong([$progress]);

        return new self(
            $progress->step->value,
            __("agents.starts.steps.{$progress->step->value}", [
                'name' => $name,
                'machine' => $machine,
            ]),
            $progress->status,
            $seconds,
            $duration,
        );
    }
}
