<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\AdvanceSequence;

use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Domain\Scripts\Contracts\ScriptCompilation;
use Domain\Scripts\Support\ScriptMomentExecution;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Concerns\RunsSequenceSteps;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Resolvers\SequenceRunResolver;
use Generator;

/**
 * Advances the run under its row lock.
 *
 * @deprecated
 */
final readonly class AdvanceSequenceHandler extends SequenceCommandHandler
{
    use InteractsWithBus;
    use RunsSequenceSteps;

    /**
     * @param  SequenceRunResolver<SequenceRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private SequenceRunResolver $run,

        // ----------[ Dependencies ]----------

        private ScriptCompilation $compiler,
        private ScriptMomentExecution $execution,

    ) {}

    /** @return Generator<int, Command<mixed>, mixed, void> */
    public function handle(AdvanceSequenceCommand $command): Generator
    {
        $sequenceRun = $this->run->followedByOrUnassigned($command->actor())->byId($command->sequenceRunId)->resolve();

        $sequenceRun->advance();

        yield from $this->runCurrentStep($sequenceRun);
    }
}
