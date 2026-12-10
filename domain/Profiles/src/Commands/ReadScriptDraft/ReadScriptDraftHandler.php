<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ReadScriptDraft;

use App\Deprecated\Support\Resolver\Attributes\Lock;
use Domain\Profiles\Commands\Support\ProfileCommandHandler;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Profiles\Resolvers\WorkingDraftResolver;
use Domain\Profiles\Support\ProfileDraftValidator;

/**
 * @deprecated
 */
final readonly class ReadScriptDraftHandler extends ProfileCommandHandler
{
    /**
     * @param  ProfileResolver<Profile>  $profile
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProfileResolver $profile,

        // ----------[ Dependencies ]----------

        private ProfileDraftValidator $drafts,

    ) {}

    public function handle(ReadScriptDraftCommand $command): ProfileDraftData
    {
        $profile = $this->profile->scriptsEditableBy($command->profile, $command->actor())->resolve();
        $draft = WorkingDraftResolver::of($profile->key)->resolve();

        $source = $draft->workingSource();

        return $this->drafts->checked($draft->profile_key, $draft->revision, $source, $draft->working_version);
    }
}
