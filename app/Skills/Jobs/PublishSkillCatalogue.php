<?php

declare(strict_types=1);

namespace App\Skills\Jobs;

use App\Bus\Contracts\JournalCommandDispatcher;
use App\Skills\Commands\RefreshRequestedSkills\RefreshRequestedSkillsCommand;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Publishes edits saved in the catalogue's pending requests.
 */
final class PublishSkillCatalogue implements ShouldQueueAfterCommit
{
    use Queueable;

    public function handle(JournalCommandDispatcher $commands): void
    {
        $commands->run(new RefreshRequestedSkillsCommand());
    }
}
