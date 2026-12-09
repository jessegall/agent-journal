<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\AdvanceSequence;

use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandAdmission;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Scripts\Contracts\ScriptCompilation;
use Domain\Scripts\Support\ScriptMomentExecution;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Concerns\RunsSequenceSteps;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Resolvers\SequenceRunResolver;
use Generator;

/**
 * Advances the run under its row lock.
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

        #[Bind('sequenceRunId'), Lock, Scoped(SequenceRunResolver::FOLLOWED_BY_OR_UNASSIGNED, 'actor', reset: true)]
        private SequenceRunResolver $run,

        // ----------[ Dependencies ]----------

        private ScriptCompilation $compiler,
        private ScriptMomentExecution $execution,
        private CommandAdmission $admission,

    ) {}

    /** @return Generator<int, Command<mixed>, mixed, void> */
    public function handle(AdvanceSequenceCommand $command): Generator
    {
        $sequenceRun = $this->run->resolve();

        $sequenceRun->advance();

        yield from $this->runCurrentStep($sequenceRun);
    }
}
