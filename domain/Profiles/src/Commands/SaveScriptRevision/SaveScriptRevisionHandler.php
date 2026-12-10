<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\SaveScriptRevision;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Domain\Profiles\Commands\OpenProfileDrafts\OpenProfileDraftsCommand;
use Domain\Profiles\Commands\SaveProfileDraft\SaveProfileDraftCommand;
use Domain\Profiles\Commands\Support\ProfileCommandHandler;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ProfileDraft;
use Domain\Profiles\Resolvers\ProfileDraftResolver;
use Domain\Profiles\Resolvers\ProfileResolver;
use Generator;

/**
 * @deprecated
 */
#[Atomic]

/**
 * Saves the working source of a profile's script draft as a new revision.
 */
final readonly class SaveScriptRevisionHandler extends ProfileCommandHandler
{
    use InteractsWithBus;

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

    ) {}

    /**
     * @return Generator<int, OpenProfileDraftsCommand|SaveProfileDraftCommand, int, int>
     */
    public function handle(SaveScriptRevisionCommand $command): Generator
    {
        $profileKey = $this->profile->scriptsEditableBy($command->profile, $command->actor())->resolve()->key;

        yield new OpenProfileDraftsCommand([$profileKey->key]);

        $draft = $this->draft->ofProfile($command->profile)->resolve();

        $workingVersion = $command->workingVersion;

        $draft->assertWorkingVersion($workingVersion);

        return yield from $this->childResult(new SaveProfileDraftCommand(
            $profileKey,
            expectedRevision: $command->savedRevision,
            source: $draft->workingSource(),
            expectedWorkingVersion: $workingVersion,
        ));
    }
}
