<?php

declare(strict_types=1);

namespace App\Shell\Commands\RecordEvidenceReads;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Shell\Models\EvidenceRead;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

final readonly class RecordEvidenceReadsHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<mixed> & RecordResolver<ProcessRun>  $processRun
     */
    public function __construct(
        #[Scoped([new IdScope(new EntryValue('command.processRunId'))])]
        private ProcessRunResolver&RecordResolver $processRun
    ) {}

    public function handle(RecordEvidenceReadsCommand $command): int
    {
        $reader = $command->dispatchedBy();
        $run = $this->processRun->resolve();

        EvidenceRead::createMany($run, $reader, $command->ranges, $command->shownRevision);

        return count($command->ranges);
    }
}
