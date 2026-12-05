<?php

declare(strict_types=1);

namespace App\Profiles\Commands\SaveProfileDraft;

use App\Bus\Contracts\CommandHandler;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Models\ProfileDraft;
use App\Profiles\Models\ProfileDraftRevision;
use App\Profiles\Models\ScriptEditorBinding;
use App\Scripts\Contracts\ScriptCompilation;

final readonly class SaveProfileDraftHandler implements CommandHandler
{
    public function __construct(private ScriptCompilation $scripts) {}

    public function handle(SaveProfileDraftCommand $command): int
    {
        $draft = ProfileDraft::findLockedForProfile($command->profile);
        $this->assertUnchanged($draft, $command);

        $author = $command->dispatchedBy();

        if ($author->isAgent()) {
            $version = $command->expectedWorkingVersion ?? throw ProfileDraftRefused::savePermissionExpired();
            $binding = ScriptEditorBinding::findLockedForAgent($command->profile, $author);
            $binding->consumeSave($version);
        }

        $this->scripts->compile($command->source);

        $revision = ProfileDraftRevision::create($draft, $command->source, $author);
        $draft->keepRevision($revision);

        return $revision->revision;
    }

    private function assertUnchanged(ProfileDraft $draft, SaveProfileDraftCommand $command): void
    {
        $saved = $draft->sourceAt($command->expectedRevision);
        $working = $draft->workingSource();

        if ($command->expectedWorkingVersion !== null) {
            $draft->assertWorkingVersion($command->expectedWorkingVersion);

            if ($command->source->toArray() !== $working->toArray()) {
                throw ProfileDraftRefused::changedText();
            }
        } elseif ($saved->toArray() !== $working->toArray()) {
            throw ProfileDraftRefused::changedText();
        }
    }
}
