<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\CancelSequence;

use App\Deprecated\Support\Resolver\Attributes\Lock;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Resolvers\SequenceRunResolver;

/**
 * Cancels the run under its row lock.
 *
 * @deprecated
 */
final readonly class CancelSequenceHandler extends SequenceCommandHandler
{
    /**
     * @param  SequenceRunResolver<SequenceRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private SequenceRunResolver $run,

    ) {}

    public function handle(CancelSequenceCommand $command): void
    {
        $sequenceRun = $this->run->followedByOrUnassigned($command->actor())->byId($command->sequenceRunId)->resolve();

        $sequenceRun->cancel();
    }
}
