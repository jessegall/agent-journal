<?php

declare(strict_types=1);

namespace App\Pipelines;

use App\Bus\Contracts\PipelineDefinition;
use App\Pipelines\Data\PendingPayload;
use App\Pipelines\Pipes\NotifyAnswer;
use App\Pipelines\Pipes\SendPayload;
use App\Processes\Data\CommandReport;

/**
 * Runs one signed call for a console command: sends it and reports its answer.
 *
 * @implements PipelineDefinition<PendingPayload, CommandReport>
 */
final readonly class RunSignedCallPipeline implements PipelineDefinition
{
    public string $input = PendingPayload::class;

    public string $output = CommandReport::class;

    public function pipes(): array
    {
        return [
            SendPayload::class,
            NotifyAnswer::class,
        ];
    }
}
