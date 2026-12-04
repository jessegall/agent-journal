<?php

declare(strict_types=1);

namespace App\Profiles\Commands\SaveScriptRevision;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Profiles\Commands\SaveProfileDraft\SaveProfileDraftCommand;
use App\Profiles\Models\ProfileDraft;
use App\Profiles\Models\ScriptEditorBinding;
use Generator;

#[AtomicChildren('A numbered revision must match the locked working copy.')]
final readonly class SaveScriptRevisionHandler implements CommandHandler
{
    /**
     * @return Generator<int, SaveProfileDraftCommand, int, int>
     */
    public function handle(SaveScriptRevisionCommand $command): Generator
    {
        ScriptEditorBinding::assertAccessTo($command->profile, $command->dispatchedBy());
        $draft = ProfileDraft::findLockedForProfile($command->profile);
        $draft->assertWorkingVersion($command->workingVersion);

        return yield new SaveProfileDraftCommand(
            $command->profile,
            $command->savedRevision,
            $draft->workingSource(),
            $command->workingVersion,
        );
    }
}
