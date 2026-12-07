<?php

declare(strict_types=1);

namespace App\Scripts\Commands\AdvanceScriptTestStep;

use App\Bus\Contracts\CommandHandler;
use App\Drivers\ScriptTest\ScriptTestDriver;
use App\Resolvers\Scripts\ScriptTestRunResolver;
use App\Scripts\Models\ScriptTestRun;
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
        if ($run->wasEditorRemoved() || $run->isOnRetiredProfile()) {
            $run->cancel();

            return true;
        }

        return false;
    }
}
