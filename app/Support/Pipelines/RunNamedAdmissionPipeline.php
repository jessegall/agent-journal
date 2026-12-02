<?php

declare(strict_types=1);

namespace App\Support\Pipelines;

use App\Bus\Contracts\PipelineDefinition;
use App\Processes\Data\CommandReport;
use App\Processes\Pipes\Run\NameAdmission;
use App\Support\Run\RunStart;

/**
 * Runs the admission the command was named.
 *
 * @implements PipelineDefinition<RunStart, CommandReport>
 */
final readonly class RunNamedAdmissionPipeline implements PipelineDefinition
{
    public string $input = RunStart::class;

    public string $output = CommandReport::class;

    public function pipes(): array
    {
        return [
            NameAdmission::class,
            RunAdmissionPipeline::class,
        ];
    }
}
