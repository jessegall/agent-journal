<?php

declare(strict_types=1);

namespace App\Scripts\Jobs;

use App\Actors\ActorReference;
use App\Drivers\ScriptTest\ScriptTestDriver;
use App\Http\Enums\PageData;
use App\Http\Events\PageDataChanged;
use App\Profiles\Models\ProfileRevisionRetirement;
use App\Profiles\Models\ScriptEditorBinding;
use App\Scripts\Models\ScriptTestRun;
use App\Scripts\Models\ScriptTestStep;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Foundation\Queue\Queueable;

final class AdvanceScriptTest implements ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly string $runId) {}

    public function handle(ConnectionInterface $database, ScriptTestDriver $driver, Dispatcher $events): void
    {
        while ($database->transaction(fn (): bool => $this->advance($driver))) {
            $events->dispatch(new PageDataChanged(PageData::ScriptTests));
        }
    }

    private function advance(ScriptTestDriver $driver): bool
    {
        $run = ScriptTestRun::findLockedById($this->runId);
        if ($run->cancelled) {
            return false;
        }

        $next = count($run->answers());
        if (! isset($run->scenario->steps[$next])) {
            return false;
        }

        $author = ActorReference::fromStored($run->author_type, $run->author_id);
        $binding = $author->isAgent() ? ScriptEditorBinding::currentForAgent($author->id) : null;
        $editorRemoved = $author->isAgent() && ($binding === null || $binding->profile_key !== $run->profile_key);

        if ($editorRemoved || ProfileRevisionRetirement::isRetired($run->profile_key, $run->profile_revision)) {
            $run->cancel();

            return true;
        }

        ScriptTestStep::record($run, $driver->answerStep($run, $next));

        return true;
    }
}
