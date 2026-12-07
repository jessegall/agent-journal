<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\RunScriptTest;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandHandler;
use App\Domains\ScriptCatalogue;
use App\Support\CommandRegistry;
use Domain\Scripts\Dtos\ScriptTestStart;
use Domain\Scripts\Drivers\ScriptTest\ScriptRecordingStore;
use App\Profiles\Data\ProfileSnapshot;
use App\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ProfileDraft;
use Domain\Profiles\Resolvers\ProfileDraftResolver;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Profiles\Resolvers\Scopes\ProfileDraftScope;
use Domain\Scripts\Contracts\ScriptChecker;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Data\ScriptTestRunReceipt;
use Domain\Scripts\Models\ScriptTestRun;
use Domain\Scripts\Rehearsal\ScriptEventFactory;
use Domain\Scripts\Support\ScriptExampleLibrary;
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
        private ScriptCatalogue $catalogue,
        private CommandRegistry $commands,

    ) {}

    public function handle(RunScriptTestCommand $command): ScriptTestRunReceipt
    {
        $this->profile->resolve();
        ProfileDraft::createForKeys([$command->profile->key]);

        $draft = $this->draft->resolve();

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
            $source = new ScriptSource($example->source);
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

        $start = new ScriptTestStart(
            $snapshot->key->key,
            $snapshot->revision,
            $draft->working_version,
            $source,
            $compiled,
            $scenario,
            $command->actor(),
            $this->admittedCommands($snapshot),
            $snapshot->start->access,
        );
        $run = ScriptTestRun::create($start);

        $resource = $run->asResource();

        return ScriptTestRunReceipt::from($resource);
    }

    /** @return list<class-string<Command<mixed>>> */
    private function admittedCommands(ProfileSnapshot $snapshot): array
    {
        $commands = array_filter($this->catalogue->commands(), function (string $command) use ($snapshot): bool {
            $grant = $this->commands->applicationAuthorizeOf($command);

            return $grant->isDefined() && $snapshot->authorization->admits($command, $grant->get())->isAllowed;
        });

        return array_values($commands);
    }
}
