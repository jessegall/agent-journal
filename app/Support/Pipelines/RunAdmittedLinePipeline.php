<?php

declare(strict_types=1);

namespace App\Support\Pipelines;

use App\Bus\Contracts\PipelineDefinition;
use App\Processes\Data\CommandReport;
use App\Processes\Pipes\Run\CheckPlanDigest;
use App\Processes\Pipes\Run\NotifyPartResults;
use App\Processes\Pipes\Run\NotifyRunEnd;
use App\Processes\Pipes\Run\OpenRunChannel;
use App\Processes\Pipes\Run\SuperviseRun;
use App\Support\Run\FetchedAdmission;

/**
 * Checks the plan against the admitted tree, runs it and reports its output and each part's result.
 *
 * @implements PipelineDefinition<FetchedAdmission, CommandReport>
 */
final readonly class RunAdmittedLinePipeline implements PipelineDefinition
{
    public string $input = FetchedAdmission::class;

    public string $output = CommandReport::class;

    public function pipes(): array
    {
        return [
            CheckPlanDigest::class,
            OpenRunChannel::class,
            SuperviseRun::class,
            NotifyRunEnd::class,
            NotifyPartResults::class,
        ];
    }
}
