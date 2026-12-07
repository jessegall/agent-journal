<?php

declare(strict_types=1);

namespace App\Shell\Commands\RecordEvidenceReads;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Shell\Models\EvidenceRead;
use App\Support\Resolver\Attributes\Bind;

final readonly class RecordEvidenceReadsHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('processRunId')]
        private ProcessRunResolver $run,

    ) {}

    public function handle(RecordEvidenceReadsCommand $command): int
    {
        $reader = $command->actor();

        $run = $this->run->resolve();

        $ranges = $command->ranges;

        EvidenceRead::createMany($run, $reader, $ranges, $command->shownRevision);

        return count($ranges);
    }
}
