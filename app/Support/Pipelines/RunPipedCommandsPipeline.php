<?php

declare(strict_types=1);

namespace App\Support\Pipelines;

use App\Bus\Contracts\PipelineDefinition;
use App\Processes\Pipes\Supervision\FinishPipedCommands;
use App\Processes\Pipes\Supervision\NotifyPipedCommandsRefused;
use App\Processes\Pipes\Supervision\PumpPipedCommands;
use App\Processes\Pipes\Supervision\QueuePipedCommands;
use App\Processes\Pipes\Supervision\SpawnPart;
use App\Support\Execution\PendingStep;
use App\Support\Execution\PipedCommands;
use App\Support\Execution\StepOutcome;
use App\Support\Pipelines\Support\Step;

/**
 * Runs a shell pipeline: its commands queued and started in turn, their output pumped from one into the next, and
 * each ended; one that does not start ends the pipeline as not found.
 *
 * @implements PipelineDefinition<PendingStep, StepOutcome>
 */
final readonly class RunPipedCommandsPipeline implements PipelineDefinition
{
    public string $input = PendingStep::class;

    public string $output = StepOutcome::class;

    public function pipes(): array
    {
        return [
            QueuePipedCommands::class,
            Step::repeated(SpawnPart::class, while: fn (PipedCommands $commands) => $commands->hasWaiting()),
            Step::conditional(
                fn (PipedCommands $commands) => $commands->isRefused,
                then: NotifyPipedCommandsRefused::class,
                else: [PumpPipedCommands::class, FinishPipedCommands::class],
            ),
        ];
    }
}
