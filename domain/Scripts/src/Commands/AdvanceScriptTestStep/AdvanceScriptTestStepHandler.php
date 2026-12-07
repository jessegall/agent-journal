<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\AdvanceScriptTestStep;

use App\Bus\Contracts\CommandHandler;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Scripts\Contracts\ScriptRevisionStatus;
use Domain\Scripts\Drivers\ScriptTest\ScriptTestDriver;
use Domain\Scripts\Models\ScriptTestRun;
use Domain\Scripts\Resolvers\ScriptTestRunResolver;

final readonly class AdvanceScriptTestStepHandler implements CommandHandler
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

    public function handle(AdvanceScriptTestStepCommand $command): bool
    {
        $run = $this->run->resolve();

        $next = $run->frame->nextOrdinal - 1;

        if ($this->hasNoNextStep($run, $next)) {
            return false;
        }

        if ($this->cancelIfUnavailable($run)) {
            return false;
        }

        $this->advanceStep($run, $next);

        return true;
    }

    private function advanceStep(ScriptTestRun $run, int $next): void
    {
        $result = $this->driver->runStep($run, $next);
        $run->createScriptTestStep($result);
        $run->advance($result);
    }

    private function cancelIfUnavailable(ScriptTestRun $run): bool
    {
        if ($this->hasRetiredSource($run)) {
            $run->cancel();

            return true;
        }

        return false;
    }

    private function hasNoNextStep(\Domain\Scripts\Models\ScriptTestRun $run, int $next): bool
    {
        return $run->cancelled || ! isset($run->scenario->steps[$next]);
    }

    private function hasRetiredSource(\Domain\Scripts\Models\ScriptTestRun $run): bool
    {
        return $run->wasEditorRemoved() || $this->revisions->isRetired($run->source_key, $run->source_revision);
    }
}
