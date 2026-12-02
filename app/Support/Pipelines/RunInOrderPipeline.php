<?php

declare(strict_types=1);

namespace App\Support\Pipelines;

use App\Bus\Contracts\PipelineDefinition;
use App\Processes\Pipes\Supervision\EndInOrder;
use App\Processes\Pipes\Supervision\RunNextInOrder;
use App\Processes\Pipes\Supervision\StartInOrder;
use App\Support\Execution\PendingStep;
use App\Support\Execution\PendingSteps;
use App\Support\Execution\StepOutcome;
use App\Support\Pipelines\Support\Step;

/**
 * Runs a step's children one after another, each in the context the one before it left.
 *
 * @implements PipelineDefinition<PendingStep, StepOutcome>
 */
final readonly class RunInOrderPipeline implements PipelineDefinition
{
    public string $input = PendingStep::class;

    public string $output = StepOutcome::class;

    public function pipes(): array
    {
        return [
            StartInOrder::class,
            Step::repeated(RunNextInOrder::class, while: fn (PendingSteps $steps) => $steps->hasNext()),
            EndInOrder::class,
        ];
    }
}
