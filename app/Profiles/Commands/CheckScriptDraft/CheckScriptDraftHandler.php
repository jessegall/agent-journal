<?php

declare(strict_types=1);

namespace App\Profiles\Commands\CheckScriptDraft;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Readers\ProfileDraftReader;
use App\Profiles\Data\ProfileDraftData;
use App\Profiles\Models\ProfileDraft;
use App\Profiles\Models\ScriptEditorBinding;

final readonly class CheckScriptDraftHandler implements CommandHandler
{
    public function __construct(private ProfileDraftReader $drafts) {}

    public function handle(CheckScriptDraftCommand $command): ProfileDraftData
    {
        ScriptEditorBinding::assertAccessTo($command->profile, $command->dispatchedBy());
        $draft = ProfileDraft::createForProfile($command->profile);
        $draft->assertWorkingVersion($command->workingVersion);

        return $this->drafts->workingCopy($draft);
    }
}
