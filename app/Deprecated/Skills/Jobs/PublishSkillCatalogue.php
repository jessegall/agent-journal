<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Jobs;

use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Skills\Commands\RefreshSkills\RefreshSkillsCommand;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Publishes edits saved in the catalogue's pending requests.
 *
 * @deprecated
 */
final class PublishSkillCatalogue implements ShouldQueueAfterCommit
{
    use Queueable;

    public function handle(JournalCommandDispatcher $commands): void
    {
        $commands->run('skill refresh', new RefreshSkillsCommand());
    }
}
