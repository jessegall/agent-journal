<?php

declare(strict_types=1);

namespace App\Scripts\Commands\RunScriptTest;

use App\Bus\Contracts\CommandHandler;
use App\Drivers\ScriptTest\ScriptRecordingStore;
use App\Profiles\Data\ProfileSnapshot;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Models\Profile;
use App\Profiles\Models\ProfileDraft;
use App\Resolvers\Profiles\ProfileDraftResolver;
use App\Resolvers\Profiles\ProfileResolver;
use App\Resolvers\Profiles\Scopes\ProfileDraftScope;
use App\Scripts\Contracts\ScriptChecker;
use App\Scripts\Data\ScriptSource;
use App\Scripts\Data\ScriptTestRunReceipt;
use App\Scripts\Models\ScriptTestRun;
use App\Scripts\Rehearsal\ScriptEventFactory;
use App\Scripts\ScriptExampleLibrary;
use App\Sessions\Contracts\ProfileRepository;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;

// ----------[ Scopes ]----------

#[Scoped(ProfileDraft::class, new ProfileDraftScope())]

#[Scoped(Profile::class, new PredicateScope('scriptsEditableBy', new Bind('profile'), new Bind('actor')))]

final readonly class RunScriptTestHandler implements CommandHandler
{
    /**
     * @param  ProfileResolver<Profile>  $profile
     * @param  ProfileDraftResolver<ProfileDraft>  $draft
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProfileResolver $profile,

        #[Lock, Load('currentRevision')]
        private ProfileDraftResolver $draft,

        // ----------[ Dependencies ]----------

        private ProfileRepository $profiles,
        private ScriptChecker $checks,
        private ScriptEventFactory $events,
        private ScriptRecordingStore $recordings,
        private ScriptExampleLibrary $examples,

    ) {}

    public function handle(RunScriptTestCommand $command): ScriptTestRunReceipt
    {
        $this->profile->resolve();
        $profile = $command->profile;
        ProfileDraft::createForKeys([$profile->key]);
        $draft = $this->draft->resolve();
        $draft->assertWorkingVersion($command->workingVersion);
        $snapshot = $this->profiles->snapshotFor($profile);
        $source = $this->sourceFor($draft, $command);

        return $this->queueTest($draft, $snapshot, $command, $source);
    }

    private function sourceFor(ProfileDraft $draft, RunScriptTestCommand $command): ScriptSource
    {
        $source = $draft->workingSource();

        $scenario = $command->scenario;

        if ($scenario->example !== null) {
            $example = $this->examples->find($scenario->example);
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
            $command->actor(),
            $check->catalogueDigest,
            $source,
        );

        $resource = $run->asResource();

        return ScriptTestRunReceipt::from($resource);
    }
}
