<?php

declare(strict_types=1);

namespace App\Support\Pipelines;

use App\Bus\Contracts\PipelineDefinition;
use App\Processes\Pipes\Supervision\EndConditional;
use App\Processes\Pipes\Supervision\RunFirstConditional;
use App\Processes\Pipes\Supervision\RunNextConditional;
use App\Processes\Pipes\Supervision\SkipNextConditional;
use App\Support\Execution\PendingStep;
use App\Support\Execution\PendingSteps;
use App\Support\Execution\StepOutcome;
use App\Support\Pipelines\Support\Step;

/**
 * Runs an && or || list: a && b runs b only when a succeeded, a || b only when it failed; a step that does not run is
 * recorded as skipped.
 *
 * @implements PipelineDefinition<PendingStep, StepOutcome>
 */
final readonly class RunConditionalPipeline implements PipelineDefinition
{
    public string $input = PendingStep::class;

    public string $output = StepOutcome::class;

    public function pipes(): array
    {
        return [
            RunFirstConditional::class,
            Step::repeated(
                Step::conditional(
                    fn (PendingSteps $steps) => $steps->doesNextStepRun(),
                    then: RunNextConditional::class,
                    else: SkipNextConditional::class,
                ),
                while: fn (PendingSteps $steps) => $steps->hasNext(),
            ),
            EndConditional::class,
        ];
    }
}
