<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\EditScriptDraft;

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

final readonly class EditScriptDraftHandler extends ProfileCommandHandler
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

        private ProfileDraftValidator $drafts,

    ) {}

    /**
     * @return Generator<int, OpenProfileDraftsCommand, mixed, ProfileDraftData>
     */
    public function handle(EditScriptDraftCommand $command): Generator
    {
        $profile = $this->profile->resolve();

        $profileKey = $profile->key->key;

        yield new OpenProfileDraftsCommand([$profileKey]);

        $draft = $this->draft->resolve();

        $change = $draft->rebase($command->change);

        $draft->edit($change);
        $draft->createProfileDraftEdit($change, $command->actor());

        $source = $draft->workingSource();

        return $this->drafts->checked($draft->profile_key, $draft->revision, $source, $draft->working_version);
    }
}
