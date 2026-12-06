<?php

declare(strict_types=1);

namespace App\Processes\Commands\MarkRunsStale;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class MarkRunsStaleHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProcessRunResolver $run,

    ) {}

    public function handle(MarkRunsStaleCommand $command): int
    {
        $runs = $this->run->unfinishedInProject($command->projectId, 1_000)->many()->resolve();

        foreach ($runs as $run) {
            $run->markStale($command->reason);
        }

        return $runs->count();
    }
}
