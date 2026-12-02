<?php

declare(strict_types=1);

namespace App\Support\Pipelines;

use App\Bus\Contracts\PipelineDefinition;
use App\Processes\Data\CommandReport;
use App\Processes\Pipes\Run\AwaitInForeground;
use App\Processes\Pipes\Run\FetchAdmission;
use App\Processes\Pipes\Run\NotifyAlreadyStarted;
use App\Support\Pipelines\Support\Step;
use App\Support\Run\FetchedAdmission;
use App\Support\Run\ForegroundAttachment;
use App\Support\Run\PendingAdmission;

/**
 * Fetches an admitted run once and runs it, unless it started before.
 *
 * @implements PipelineDefinition<PendingAdmission, CommandReport>
 */
final readonly class RunAdmissionPipeline implements PipelineDefinition
{
    public string $input = PendingAdmission::class;

    public string $output = CommandReport::class;

    public function pipes(): array
    {
        // Under a custodian the call only waits: the run the custodian starts takes the admission itself.
        return [
            Step::conditional(
                fn () => getenv(ForegroundAttachment::CUSTODIAN_VARIABLE) !== false,
                then: AwaitInForeground::class,
                else: [
                    FetchAdmission::class,
                    Step::conditional(
                        fn (FetchedAdmission $admission) => $admission->isAlreadyStarted(),
                        then: NotifyAlreadyStarted::class,
                        else: RunAdmittedLinePipeline::class,
                    ),
                ],
            ),
        ];
    }
}
