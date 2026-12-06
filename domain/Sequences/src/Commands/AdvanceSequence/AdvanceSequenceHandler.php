<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\AdvanceSequence;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Resolvers\SequenceRunResolver;

/**
 * Advances the run under its row lock.
 */
final readonly class AdvanceSequenceHandler extends SequenceCommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SequenceRunResolver $run,

    ) {}

    public function handle(AdvanceSequenceCommand $command): void
    {
        $sequenceRun = $this->run->lockedById($command->sequenceRunId)->resolve();
        $sequenceRun->advance();
    }
}
