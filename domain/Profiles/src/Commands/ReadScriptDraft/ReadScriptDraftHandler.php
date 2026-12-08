<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ReadScriptDraft;

use App\Bus\Contracts\CommandHandler;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Processes\Readers\ProfileDraftReader;
use Domain\Profiles\Resolvers\ProfileResolver;

final readonly class ReadScriptDraftHandler implements CommandHandler
{
    /**
     * @param  ProfileResolver<Profile>  $profile
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Scoped(ProfileResolver::SCRIPTS_EDITABLE_BY, key: 'profile')]
        private ProfileResolver $profile,

        // ----------[ Dependencies ]----------

        private ProfileDraftReader $drafts,

    ) {}

    public function handle(ReadScriptDraftCommand $command): ProfileDraftData
    {
        $this->profile->resolve();

        return $this->drafts->draft($command->profile);
    }
}
