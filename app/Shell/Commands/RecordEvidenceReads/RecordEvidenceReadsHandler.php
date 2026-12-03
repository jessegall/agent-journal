<?php

declare(strict_types=1);

namespace App\Shell\Commands\RecordEvidenceReads;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ProcessRun;
use App\Shell\Models\EvidenceRead;

final readonly class RecordEvidenceReadsHandler implements CommandHandler
{
    public function handle(RecordEvidenceReadsCommand $command): int
    {
        $reader = $command->dispatchedBy();
        $run = ProcessRun::query()->whereKey($command->processRunId)->sole();

        EvidenceRead::createMany($run, $reader, $command->ranges, $command->shownRevision);

        return count($command->ranges);
    }
}
