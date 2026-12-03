<?php

declare(strict_types=1);

namespace App\Skills\Jobs;

use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use App\Skills\Commands\RefreshSkills\RefreshSkillsCommand;
use App\Skills\Models\SkillRefreshRequest;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/** Publishes edits saved in the catalogue's pending requests. */
final class PublishSkillCatalogue implements ShouldQueueAfterCommit
{
    use Queueable;

    public function handle(JournalCommands $commands): void
    {
        if (SkillRefreshRequest::pendingIds() === []) {
            return;
        }

        $commands->runAsJournal(CommandEntry::SkillRefresh, 'skill refresh', new RefreshSkillsCommand());
    }
}
