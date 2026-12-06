<?php

declare(strict_types=1);

namespace App\Profiles\Commands\EditScriptDraft;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Readers\ProfileDraftReader;
use App\Profiles\Data\ProfileDraftData;
use App\Profiles\Models\ProfileDraftEdit;
use App\Profiles\ProfileDraftService;
use App\Profiles\Support\DraftHistory;
use App\Resolvers\Profiles\ProfileResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class EditScriptDraftHandler implements CommandHandler
{
    public function __construct(
        private DraftHistory $history,
        private ProfileDraftReader $drafts,
        private ProfileDraftService $profileDrafts,
        #[Resolver(lock: true)]
        private ProfileResolver $profileResolver,
    ) {}

    public function handle(EditScriptDraftCommand $command): ProfileDraftData
    {
        $this->profileResolver->scriptsEditableBy($command->profile, $command->dispatchedBy())->resolve();
        $draft = $this->profileDrafts->lockedDraftOf($command->profile);
        $change = $this->history->translate($draft, $command->change);
        $draft->edit($change);
        ProfileDraftEdit::create($draft, $change, $command->dispatchedBy());

        return $this->drafts->workingCopy($draft);
    }
}
