<?php

declare(strict_types=1);

namespace App\Support\Pipelines;

use App\Bus\Contracts\PipelineDefinition;
use App\Processes\Data\CommandReport;
use App\Processes\Pipes\Run\StartPermitRun;
use App\Support\Run\RunStart;

/**
 * Starts and runs the evidence run a permit allows.
 *
 * @implements PipelineDefinition<RunStart, CommandReport>
 */
final readonly class RunPermitPipeline implements PipelineDefinition
{
    public string $input = RunStart::class;

    public string $output = CommandReport::class;

    public function pipes(): array
    {
        return [
            StartPermitRun::class,
            RunAdmissionPipeline::class,
        ];
    }
}
