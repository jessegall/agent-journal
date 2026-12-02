<?php

declare(strict_types=1);

namespace App\Support\Pipelines;

use App\Bus\Contracts\PipelineDefinition;
use App\Processes\Execution\SpawnedPart;
use App\Processes\Execution\SpawnRefused;
use App\Processes\Pipes\Supervision\DrainPart;
use App\Processes\Pipes\Supervision\FinishPart;
use App\Processes\Pipes\Supervision\NotifySpawnRefused;
use App\Processes\Pipes\Supervision\QueuePart;
use App\Processes\Pipes\Supervision\SpawnPart;
use App\Support\Execution\PendingPart;
use App\Support\Execution\StepOutcome;
use App\Support\Pipelines\Support\Step;

/**
 * Runs a command as one part of a step: queued, started, its output read and its end recorded, or ended as not found
 * when it did not start.
 *
 * @implements PipelineDefinition<PendingPart, StepOutcome>
 */
final readonly class RunExternalPartPipeline implements PipelineDefinition
{
    public string $input = PendingPart::class;

    public string $output = StepOutcome::class;

    public function pipes(): array
    {
        return [
            QueuePart::class,
            SpawnPart::class,
            Step::conditional(
                fn (SpawnedPart|SpawnRefused $attempt) => $attempt instanceof SpawnedPart,
                then: [DrainPart::class, FinishPart::class],
                else: NotifySpawnRefused::class,
            ),
        ];
    }
}
