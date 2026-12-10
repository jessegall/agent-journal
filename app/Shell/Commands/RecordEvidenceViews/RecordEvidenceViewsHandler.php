<?php

declare(strict_types=1);

namespace App\Shell\Commands\RecordEvidenceViews;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;

final readonly class RecordEvidenceViewsHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('processRunId')]
        private ProcessRunResolver $run,

    ) {}

    public function handle(RecordEvidenceViewsCommand $command): int
    {
        $reader = $command->actor();

        $run = $this->run->resolve();

        $ranges = $command->ranges;

        $run->createEvidenceReads($reader, $ranges, $command->shownRevision);

        return count($ranges);
    }
}
