<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\AdvanceScriptTestStep;

use App\Bus\Attributes\Atomic;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Scripts\Commands\CancelScriptTestRun\CancelScriptTestRunCommand;
use Domain\Scripts\Commands\Support\ScriptCommandHandler;
use Domain\Scripts\Contracts\ScriptRevisionStatus;
use Domain\Scripts\Drivers\ScriptTest\ScriptTestDriver;
use Domain\Scripts\Models\ScriptTestRun;
use Domain\Scripts\Resolvers\ScriptTestRunResolver;
use Generator;

#[Atomic]
final readonly class AdvanceScriptTestStepHandler extends ScriptCommandHandler
{
    /**
     * @param  ScriptTestRunResolver<ScriptTestRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private ScriptTestRunResolver $run,

        // ----------[ Dependencies ]----------

        private ScriptTestDriver $driver,
        private ScriptRevisionStatus $revisions,

    ) {}

    /** @return Generator<int, CancelScriptTestRunCommand, null, bool> */
    public function handle(AdvanceScriptTestStepCommand $command): Generator
    {
        $run = $this->run->resolve();

        $next = $run->frame->nextOrdinal - 1;

        if ($this->hasNoNextStep($run, $next)) {
            return false;
        }

        if ($this->hasRetiredSource($run)) {
            yield new CancelScriptTestRunCommand($run->id);

            return false;
        }

        $this->advanceStep($run, $next);

        return true;
    }

    private function advanceStep(ScriptTestRun $run, int $next): void
    {
        $input = $run->stepInput($next);
        $result = $this->driver->runStep($input);
        $run->createScriptTestStep($result);
        $run->advance($result);
    }

    private function hasNoNextStep(ScriptTestRun $run, int $next): bool
    {
        return $run->cancelled || ! isset($run->scenario->steps[$next]);
    }

    private function hasRetiredSource(ScriptTestRun $run): bool
    {
        return $run->wasEditorRemoved() || $this->revisions->isRetired($run->source_key, $run->source_revision);
    }
}
