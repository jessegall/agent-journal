<?php

declare(strict_types=1);

namespace App\Scripts\Commands\RunScriptTest;

use App\Bus\Contracts\CommandHandler;
use App\Drivers\ScriptTest\ScriptRecordings;
use App\Profiles\Data\ProfileSnapshot;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Models\ProfileDraft;
use App\Resolvers\Profiles\ProfileDraftResolver;
use App\Resolvers\Profiles\ProfileResolver;
use App\Scripts\Contracts\ScriptChecker;
use App\Scripts\Data\ScriptSource;
use App\Scripts\Data\ScriptTestRunReceipt;
use App\Scripts\Models\ScriptTestRun;
use App\Scripts\Rehearsal\ScriptEventFactory;
use App\Scripts\ScriptExampleLibrary;
use App\Sessions\Contracts\ProfileRepository;
use App\Support\Resolver\Attributes\Resolver;

final readonly class RunScriptTestHandler implements CommandHandler
{
    public function __construct(
        private ProfileRepository $profiles,
        private ScriptChecker $checks,
        private ScriptEventFactory $events,
        private ScriptRecordings $recordings,
        private ScriptExampleLibrary $examples,
        #[Resolver]
        private ProfileDraftResolver $profileDraftResolver,
        #[Resolver]
        private ProfileResolver $profileResolver,
    ) {}

    public function handle(RunScriptTestCommand $command): ScriptTestRunReceipt
    {
        $this->profileResolver->lockedForScriptWork($command->profile, $command->dispatchedBy())->resolve();
        ProfileDraft::createMissing([$command->profile->key]);
        $draft = $this->profileDraftResolver->lockedFor($command->profile)->resolve();
        $draft->assertWorkingVersion($command->workingVersion);
        $snapshot = $this->profiles->snapshotFor($command->profile);
        $source = $this->sourceFor($draft, $command);

        return $this->queueTest($draft, $snapshot, $command, $source);
    }

    private function sourceFor(ProfileDraft $draft, RunScriptTestCommand $command): ScriptSource
    {
        $source = $draft->workingSource();

        if ($command->scenario->example !== null) {
            $example = $this->examples->find($command->scenario->example);
            $source = ScriptSource::from(['text' => $example->source]);
        }

        return $source;
    }

    private function queueTest(
        ProfileDraft $draft,
        ProfileSnapshot $snapshot,
        RunScriptTestCommand $command,
        ScriptSource $source,
    ): ScriptTestRunReceipt {
        $check = $this->checks->check($source);
        $compiled = $check->compiled ?? throw ProfileDraftRefused::invalidScript($command->profile);
        $scenario = $this->recordings->pin($command->scenario);

        foreach ($scenario->steps as $step) {
            if (str_starts_with($step->trigger, 'EVENT ')) {
                $this->events->event($step);
            }
        }

        $run = ScriptTestRun::create(
            $draft,
            $snapshot,
            $compiled,
            $scenario,
            $command->dispatchedBy(),
            $check->catalogueDigest,
            $source,
        );

        $resource = $run->asResource();

        return ScriptTestRunReceipt::from($resource);
    }
}
