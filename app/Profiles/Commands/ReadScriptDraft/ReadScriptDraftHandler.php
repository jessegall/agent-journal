<?php

declare(strict_types=1);

namespace App\Profiles\Commands\ReadScriptDraft;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Readers\ProfileDraftReader;
use App\Profiles\Data\ProfileDraftData;
use App\Profiles\Models\Profile;
use App\Resolvers\Profiles\ProfileResolver;
use App\Support\Resolver\Attributes\Locked;

final readonly class ReadScriptDraftHandler implements CommandHandler
{
    /**
     * @param  ProfileResolver<Profile>  $profile
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private ProfileResolver $profile,

        // ----------[ Dependencies ]----------

        private ProfileDraftReader $drafts,

    ) {}

    public function handle(ReadScriptDraftCommand $command): ProfileDraftData
    {
        $this->profile->scriptsEditableBy($command->profile, $command->dispatchedBy())->resolve();

        return $this->drafts->draft($command->profile);
    }
}
