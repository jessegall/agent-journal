<?php

declare(strict_types=1);

namespace App\Processes\Pipes\Supervision;

use App\Processes\Support\PipelineAdapter;
use App\Processes\Support\Pipelines\ExecuteStepPipeline;
use App\Support\Execution\PendingStep;
use App\Support\Execution\PendingSteps;
use App\Support\Execution\StepOutcome;

/**
 * Runs the next step of a sequence in the context the step before it left.
 *
 * @extends PipelineAdapter<PendingSteps, StepOutcome>
 */
final readonly class RunNextInOrder extends PipelineAdapter
{
    protected function definition(): string
    {
        return ExecuteStepPipeline::class;
    }

    protected function produces(): string
    {
        return StepOutcome::class;
    }

    protected function into(object $input): PendingStep
    {
        return $input->next();
    }

    protected function back(object $outcome, object $input): PendingSteps
    {
        return $input->after($outcome);
    }
}
