<?php

declare(strict_types=1);

namespace App\Scripts\Commands\AdvanceScriptTestStep;

use App\Actors\ActorReference;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\ScriptTest\ScriptTestDriver;
use App\Profiles\Models\ProfileRevisionRetirement;
use App\Profiles\Models\ScriptEditorBinding;
use App\Scripts\Models\ScriptTestRun;

final readonly class AdvanceScriptTestStepHandler implements CommandHandler
{
    public function __construct(private ScriptTestDriver $driver) {}

    public function handle(AdvanceScriptTestStepCommand $command): bool
    {
        $run = ScriptTestRun::findLockedById($command->runId);
        $next = $run->frame->nextOrdinal - 1;

        if ($run->cancelled || ! isset($run->scenario->steps[$next])) {
            return false;
        }

        if ($this->wasEditorRemoved($run) || ProfileRevisionRetirement::isRetired($run->profile_key, $run->profile_revision)) {
            $run->cancel();

            return false;
        }

        $run->advance($this->driver->runStep($run, $next));

        return true;
    }

    private function wasEditorRemoved(ScriptTestRun $run): bool
    {
        $author = ActorReference::fromStored($run->author_type, $run->author_id);

        if (! $author->isAgent()) {
            return false;
        }

        $binding = ScriptEditorBinding::findCurrentForAgent($author->id);

        return $binding === null || $binding->profile_key !== $run->profile_key;
    }
}
