<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\AdvanceSequence;

use App\Bus\Contracts\Command;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Resolvers\SequenceRunResolver;
use Domain\Sequences\Support\SequenceScriptRunner;
use Generator;

/**
 * Advances the run under its row lock.
 */
final readonly class AdvanceSequenceHandler extends SequenceCommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SequenceRunResolver $run,

        // ----------[ Dependencies ]----------

        private SequenceScriptRunner $scripts,

    ) {}

    /** @return Generator<int, Command<mixed>, mixed, void> */
    public function handle(AdvanceSequenceCommand $command): Generator
    {
        $sequenceRun = $this->run->lockedById($command->sequenceRunId)->resolve();

        $sequenceRun->advance();

        yield from $this->scripts->runCurrentStep($sequenceRun);
    }
}
