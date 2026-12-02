<?php

declare(strict_types=1);

namespace App\Support\Pipelines;

use App\Bus\Contracts\PipelineDefinition;
use App\Processes\Data\CommandReport;
use App\Processes\Pipes\Run\AdmitLine;
use App\Support\Run\RunStart;

/**
 * Admits a direct line through the one shell admission and runs it; a refusal stops it before anything starts.
 *
 * @implements PipelineDefinition<RunStart, CommandReport>
 */
final readonly class RunLinePipeline implements PipelineDefinition
{
    public string $input = RunStart::class;

    public string $output = CommandReport::class;

    public function pipes(): array
    {
        return [
            AdmitLine::class,
            RunAdmissionPipeline::class,
        ];
    }
}
