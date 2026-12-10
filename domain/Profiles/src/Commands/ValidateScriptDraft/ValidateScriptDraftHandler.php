<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ValidateScriptDraft;

use App\Bus\Attributes\Atomic;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Profiles\Commands\OpenProfileDrafts\OpenProfileDraftsCommand;
use Domain\Profiles\Commands\Support\ProfileCommandHandler;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ProfileDraft;
use Domain\Profiles\Resolvers\ProfileDraftResolver;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Profiles\Resolvers\Scopes\ProfileDraftScope;
use Domain\Profiles\Support\ProfileDraftValidator;
use Generator;

#[Atomic]

final readonly class ValidateScriptDraftHandler extends ProfileCommandHandler
{
    /**
     * @param  ProfileDraftResolver<ProfileDraft>  $draft
     * @param  ProfileResolver<Profile>  $profile
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('currentRevision'), Scoped(new ProfileDraftScope())]
        private ProfileDraftResolver $draft,

        #[Lock, Scoped(ProfileResolver::SCRIPTS_EDITABLE_BY, 'profile')]
        private ProfileResolver $profile,

        // ----------[ Dependencies ]----------

        private ProfileDraftValidator $drafts,

    ) {}

    /**
     * @return Generator<int, OpenProfileDraftsCommand, mixed, ProfileDraftData>
     */
    public function handle(ValidateScriptDraftCommand $command): Generator
    {
        $profile = $this->profile->resolve();

        $profileKey = $profile->key->key;

        yield new OpenProfileDraftsCommand([$profileKey]);

        $draft = $this->draft->resolve();

        $draft->assertWorkingVersion($command->workingVersion);

        $source = $draft->workingSource();

        return $this->drafts->checked($draft->profile_key, $draft->revision, $source, $draft->working_version);
    }
}
