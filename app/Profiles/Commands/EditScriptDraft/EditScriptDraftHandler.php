<?php

declare(strict_types=1);

namespace App\Profiles\Commands\EditScriptDraft;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Readers\ProfileDraftReader;
use App\Profiles\Data\ProfileDraftData;
use App\Profiles\Models\Profile;
use App\Profiles\Models\ProfileDraft;
use App\Profiles\Models\ProfileDraftEdit;
use App\Profiles\Support\DraftHistory;
use App\Resolvers\Profiles\ProfileDraftResolver;
use App\Resolvers\Profiles\ProfileResolver;
use App\Resolvers\Profiles\Scopes\ProfileDraftScope;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;

// ----------[ Resolver Scopes ]----------

#[Scoped(ProfileDraft::class, new ProfileDraftScope())]

final readonly class EditScriptDraftHandler implements CommandHandler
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

        private DraftHistory $history,
        private ProfileDraftReader $drafts,

    ) {}

    public function handle(EditScriptDraftCommand $command): ProfileDraftData
    {
        $this->profile->scriptsEditableBy($command->profile, $command->dispatchedBy())->resolve();
        ProfileDraft::createForKeys([$command->profile->key]);
        $draft = $this->draft->resolve();
        $change = $this->history->translate($draft, $command->change);
        $draft->edit($change);
        ProfileDraftEdit::create($draft, $change, $command->dispatchedBy());

        return $this->drafts->workingCopy($draft);
    }
}
