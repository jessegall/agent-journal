<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\AdvanceSequence;

use App\Bus\Contracts\Command;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Resolvers\SequenceRunResolver;
use Domain\Sequences\Support\SequenceScriptRunner;
use Generator;

/**
 * Advances the run under its row lock.
 */
final readonly class AdvanceSequenceHandler extends SequenceCommandHandler
{
    /**
     * @param  SequenceRunResolver<SequenceRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('sequenceRunId'), Lock, Scoped(SequenceRunResolver::FOLLOWED_BY_OR_UNASSIGNED, 'actor', reset: true)]
        private SequenceRunResolver $run,

        // ----------[ Dependencies ]----------

        private SequenceScriptRunner $scripts,

    ) {}

    /** @return Generator<int, Command<mixed>, mixed, void> */
    public function handle(AdvanceSequenceCommand $command): Generator
    {
        $sequenceRun = $this->run->resolve();

        $sequenceRun->advance();

        yield from $this->scripts->runCurrentStep($sequenceRun);
    }
}
