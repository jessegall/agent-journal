<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Domain\Scripts\Runs\StepAt;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * One step a run takes: the step, and every store value the run read up to it, by the name the script calls it.
 */
final class RunScriptStepData extends JournalData
{
    /**
     * @param  ScriptRunStepData  $step
     * @param  array<string, mixed>  $reads
     */
    public function __construct(
        public readonly ScriptRunStepData $step,
        #[Present]
        public readonly array $reads,
    ) {}

    /**
     * The step a run is at, with the store values it read up to it.
     *
     * @param  StepAt  $step
     * @param  array<string, mixed>  $reads
     * @return self
     */
    public static function of(StepAt $step, array $reads): self
    {
        return self::from([
            'step' => ScriptRunStepData::at($step->number, $step->line, $step->given),
            'reads' => $reads,
        ]);
    }
}
