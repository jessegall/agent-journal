<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\CancelSequence;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Resolvers\SequenceRunResolver;

/**
 * Cancels the run under its row lock.
 */
final readonly class CancelSequenceHandler extends SequenceCommandHandler
{
    /**
     * @param  SequenceRunResolver<SequenceRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('sequenceRunId'), Lock, Scoped(SequenceRunResolver::FOLLOWED_BY_OR_UNASSIGNED, 'actor', reset: true)]
        private SequenceRunResolver $run,

    ) {}

    public function handle(CancelSequenceCommand $command): void
    {
        $sequenceRun = $this->run->resolve();

        $sequenceRun->cancel();
    }
}
