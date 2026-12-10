<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\AdvanceSequence;

use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandAdmission;
use App\Support\Resolver\Attributes\Lock;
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

        #[Lock]
        private SequenceRunResolver $run,

        // ----------[ Dependencies ]----------

        private ScriptCompilation $compiler,
        private ScriptMomentExecution $execution,
        private CommandAdmission $admission,

    ) {}

    /** @return Generator<int, Command<mixed>, mixed, void> */
    public function handle(AdvanceSequenceCommand $command): Generator
    {
        $sequenceRun = $this->run->followedByOrUnassigned($command->actor())->byId($command->sequenceRunId)->resolve();

        $sequenceRun->advance();

        yield from $this->runCurrentStep($sequenceRun);
    }
}
