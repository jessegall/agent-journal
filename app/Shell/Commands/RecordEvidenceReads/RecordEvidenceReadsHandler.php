<?php

declare(strict_types=1);

namespace App\Shell\Commands\RecordEvidenceReads;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Shell\Models\EvidenceRead;
use App\Support\Resolver\Attributes\Resolver;

final readonly class RecordEvidenceReadsHandler implements CommandHandler
{
    public function __construct(#[Resolver]
        private ProcessRunResolver $processRunResolver) {}

    public function handle(RecordEvidenceReadsCommand $command): int
    {
        $reader = $command->dispatchedBy();
        $run = $this->processRunResolver->oneById($command->processRunId)->resolve();

        EvidenceRead::createMany($run, $reader, $command->ranges, $command->shownRevision);

        return count($command->ranges);
    }
}
