<?php

declare(strict_types=1);

namespace App\Skills\Jobs;

use App\Bus\Contracts\JournalCommandDispatcher;
use App\Resolvers\Skills\PendingSkillRefreshResolver;
use App\Skills\Commands\RefreshSkills\RefreshSkillsCommand;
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
        $hasPending = PendingSkillRefreshResolver::now()->resolve();

        if (! $hasPending) {
            return;
        }

        $commands->run(new RefreshSkillsCommand());
    }
}
