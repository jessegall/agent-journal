<?php

declare(strict_types=1);

namespace App\Profiles\Commands\EditScriptDraft;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Readers\ProfileDraftReader;
use App\Profiles\Data\ProfileDraftData;
use App\Profiles\Models\Profile;
use App\Profiles\Models\ProfileDraftEdit;
use App\Profiles\ProfileDraftService;
use App\Profiles\Support\DraftHistory;
use App\Resolvers\Profiles\ProfileResolver;
use App\Support\Resolver\Attributes\Locked;

final readonly class EditScriptDraftHandler implements CommandHandler
{
    /**
     * @param  ProfileResolver<Profile>  $profile
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private ProfileResolver $profile,

        // ----------[ Dependencies ]----------

        private DraftHistory $history,
        private ProfileDraftReader $drafts,
        private ProfileDraftService $profileDrafts,

    ) {}

    public function handle(EditScriptDraftCommand $command): ProfileDraftData
    {
        $this->profile->scriptsEditableBy($command->profile, $command->dispatchedBy())->resolve();
        $draft = $this->profileDrafts->lockedDraftOf($command->profile);
        $change = $this->history->translate($draft, $command->change);
        $draft->edit($change);
        ProfileDraftEdit::create($draft, $change, $command->dispatchedBy());

        return $this->drafts->workingCopy($draft);
    }
}
