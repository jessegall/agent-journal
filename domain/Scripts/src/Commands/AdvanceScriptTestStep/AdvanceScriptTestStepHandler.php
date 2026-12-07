<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\AdvanceScriptTestStep;

use App\Bus\Contracts\CommandHandler;
use Domain\Scripts\Contracts\ScriptRevisionStatus;
use Domain\Scripts\Drivers\ScriptTest\ScriptTestDriver;
use Domain\Scripts\Resolvers\ScriptTestRunResolver;
use Domain\Scripts\Models\ScriptTestRun;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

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

        if ($run->cancelled || ! isset($run->scenario->steps[$next])) {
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
        if ($run->wasEditorRemoved() || $this->revisions->isRetired($run->profile_key, $run->profile_revision)) {
            $run->cancel();

            return true;
        }

        return false;
    }
}
