<?php

declare(strict_types=1);

namespace App\Scripts\Commands\RunScriptTest;

use App\Bus\Contracts\CommandHandler;
use App\Drivers\ScriptTest\ScriptRecordings;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Models\ProfileDraft;
use App\Profiles\Models\ScriptEditorBinding;
use App\Scripts\Contracts\ScriptChecker;
use App\Scripts\Jobs\AdvanceScriptTest;
use App\Scripts\Models\ScriptTestRun;
use App\Scripts\Rehearsal\ScriptEventFactory;
use App\Scripts\Resources\ScriptTestRunResource;
use App\Sessions\Contracts\ProfileRepository;
use Illuminate\Contracts\Bus\Dispatcher;

final readonly class RunScriptTestHandler implements CommandHandler
{
    public function __construct(
        private ProfileRepository $profiles,
        private ScriptChecker $checks,
        private ScriptEventFactory $events,
        private ScriptRecordings $recordings,
        private Dispatcher $jobs,
    ) {}

    public function handle(RunScriptTestCommand $command): ScriptTestRunResource
    {
        ScriptEditorBinding::assertAccessTo($command->profile, $command->dispatchedBy());
        $draft = ProfileDraft::lockFor($command->profile);
        $draft->assertWorkingVersion($command->workingVersion);
        $snapshot = $this->profiles->snapshotFor($command->profile);
        $check = $this->checks->check($draft->workingSource());
        $compiled = $check->compiled ?? throw ProfileDraftRefused::invalidScript($command->profile);
        $scenario = $this->recordings->pin($command->scenario);

        foreach ($scenario->steps as $step) {
            if (str_starts_with($step->trigger, 'EVENT ')) {
                $this->events->event($step);
            }
        }

        $run = ScriptTestRun::create(
            $draft, $snapshot, $compiled, $scenario, $command->dispatchedBy(), $check->catalogueDigest,
        );
        $this->jobs->dispatch(new AdvanceScriptTest($run->id));

        return $run->asResource();
    }
}
