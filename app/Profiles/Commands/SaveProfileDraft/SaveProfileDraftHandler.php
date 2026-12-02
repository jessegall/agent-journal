<?php

declare(strict_types=1);

namespace App\Profiles\Commands\SaveProfileDraft;

use App\Bus\Contracts\CommandHandler;
use App\Profiles\Models\ProfileDraft;
use App\Profiles\Models\ProfileDraftRevision;

final readonly class SaveProfileDraftHandler implements CommandHandler
{
    public function handle(SaveProfileDraftCommand $command): int
    {
        $key = $command->profile->key;
        $draft = ProfileDraft::createForProfiles([$key])[$key];
        $draft->sourceAt($command->expectedRevision);
        $revision = ProfileDraftRevision::create($draft, $command->source, $command->dispatchedBy());
        $draft->revision = $revision->revision;
        $draft->current_revision_id = $revision->id;
        $draft->save();

        return $revision->revision;
    }
}
