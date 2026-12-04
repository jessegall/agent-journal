<?php

declare(strict_types=1);

namespace App\Profiles\Commands\EditScriptDraft;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Readers\ProfileDraftReader;
use App\Profiles\Data\ProfileDraftData;
use App\Profiles\Models\ProfileDraft;
use App\Profiles\Models\ProfileDraftEdit;
use App\Profiles\Models\ScriptEditorBinding;
use App\Profiles\Support\DraftHistory;

final readonly class EditScriptDraftHandler implements CommandHandler
{
    public function __construct(private DraftHistory $history, private ProfileDraftReader $drafts) {}

    public function handle(EditScriptDraftCommand $command): ProfileDraftData
    {
        ScriptEditorBinding::assertAccessTo($command->profile, $command->dispatchedBy());
        $draft = ProfileDraft::findLockedForProfile($command->profile);
        $change = $this->history->translate($draft, $command->change);
        $draft->edit($change);
        ProfileDraftEdit::create($draft, $change, $command->dispatchedBy());

        return $this->drafts->workingCopy($draft);
    }
}
