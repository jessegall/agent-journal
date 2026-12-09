<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\RunScriptTest;

use App\Bus\Attributes\Atomic;
use App\Sessions\Contracts\AgentProfileReader;
use App\Sessions\Data\ProfileSnapshot;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Profiles\Commands\OpenProfileDrafts\OpenProfileDraftsCommand;
use Domain\Profiles\Commands\Support\ProfileCommandHandler;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ProfileDraft;
use Domain\Profiles\Resolvers\ProfileDraftResolver;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Profiles\Resolvers\Scopes\ProfileDraftScope;
use Domain\Scripts\Contracts\ScriptValidator;
use Domain\Scripts\Data\ScriptScenarioStep;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Data\ScriptTestRunReceipt;
use Domain\Scripts\Drivers\ScriptTest\ScriptRecordingStore;
use Domain\Scripts\Models\ScriptTestRun;
use Domain\Scripts\Support\Rehearsal\ScriptEventFactory;
use Domain\Scripts\Support\ScriptExampleLibrary;
use Domain\Scripts\Support\ScriptTestStart;
use Generator;

#[Atomic]

final readonly class RunScriptTestHandler extends ProfileCommandHandler
{
    /**
     * @param  ProfileResolver<Profile>  $profile
     * @param  ProfileDraftResolver<ProfileDraft>  $draft
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Scoped(ProfileResolver::SCRIPTS_EDITABLE_BY, 'profile')]
        private ProfileResolver $profile,

        #[Lock, Load('currentRevision'), Scoped(new ProfileDraftScope())]
        private ProfileDraftResolver $draft,

        // ----------[ Dependencies ]----------

        private AgentProfileReader $profiles,
        private ScriptValidator $validations,
        private ScriptEventFactory $events,
        private ScriptRecordingStore $recordings,
        private ScriptExampleLibrary $examples,

    ) {}

    /**
     * @return Generator<int, OpenProfileDraftsCommand, mixed, ScriptTestRunReceipt>
     */
    public function handle(RunScriptTestCommand $command): Generator
    {
        $profileKey = $this->profile->resolve()->key;

        yield new OpenProfileDraftsCommand([$profileKey->key]);

        $draft = $this->draft->resolve();

        $draft->assertWorkingVersion($command->workingVersion);

        $snapshot = $this->profiles->snapshotFor($profileKey);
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
        $validation = $this->validations->validate($source);
        $compiled = $validation->compiled ?? throw ProfileDraftRefused::invalidScript($command->profile);
        $scenario = $this->recordings->pin($command->scenario);

        foreach ($scenario->steps as $step) {
            if ($this->hasEventTrigger($step)) {
                $this->events->event($step);
            }
        }

        $draftResource = $draft->asResource();

        $start = new ScriptTestStart(
            $snapshot->key->key,
            $snapshot->revision,
            $draftResource->workingVersion,
            $source,
            $compiled,
            $scenario,
            $command->actor(),
            $snapshot->authorization,
            $snapshot->start->access,
        );

        $run = ScriptTestRun::create($start);

        $resource = $run->asResource();

        return ScriptTestRunReceipt::ofRun($resource);
    }

    private function hasEventTrigger(ScriptScenarioStep $step): bool
    {
        return str_starts_with($step->trigger, 'EVENT ');
    }
}
