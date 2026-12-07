<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\CancelSequence;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Resolvers\SequenceRunResolver;

/**
 * Cancels the run under its row lock.
 */
final readonly class CancelSequenceHandler extends SequenceCommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SequenceRunResolver $run,

    ) {}

    public function handle(CancelSequenceCommand $command): void
    {
        $sequenceRun = $this->run->lockedById($command->sequenceRunId)->resolve();

        $sequenceRun->cancel();
    }
}
