<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\SaveScriptRevision;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Profiles\Commands\OpenProfileDrafts\OpenProfileDraftsCommand;
use Domain\Profiles\Commands\SaveProfileDraft\SaveProfileDraftCommand;
use Domain\Profiles\Commands\Support\ProfileCommandHandler;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ProfileDraft;
use Domain\Profiles\Resolvers\ProfileDraftResolver;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Profiles\Resolvers\Scopes\ProfileDraftScope;
use Generator;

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

        #[Lock, Scoped(ProfileResolver::SCRIPTS_EDITABLE_BY, 'profile')]
        private ProfileResolver $profile,

        #[Lock, Load('currentRevision'), Scoped(new ProfileDraftScope())]
        private ProfileDraftResolver $draft,

    ) {}

    /**
     * @return Generator<int, OpenProfileDraftsCommand|SaveProfileDraftCommand, int, int>
     */
    public function handle(SaveScriptRevisionCommand $command): Generator
    {
        $this->profile->resolve();

        $profile = $command->profile;

        yield new OpenProfileDraftsCommand([$profile->key]);

        $draft = $this->draft->resolve();

        $workingVersion = $command->workingVersion;

        $draft->assertWorkingVersion($workingVersion);

        return yield from $this->childResult(new SaveProfileDraftCommand(
            $profile,
            expectedRevision: $command->savedRevision,
            source: $draft->workingSource(),
            expectedWorkingVersion: $workingVersion,
        ));
    }
}
