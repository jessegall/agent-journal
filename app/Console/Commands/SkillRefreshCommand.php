<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Bus\Enums\CommandEntry;
use App\Bus\JournalCommandDispatcher;
use App\Skills\Commands\RefreshSkills\RefreshSkillsCommand;
use App\Skills\Data\RefreshResult;
use App\Skills\SkillTablesExistenceCheck;
use Illuminate\Console\Command;

/**
 * The host's start-up and update step, as the journal itself: checks and renders the catalogue as one generation.
 */
final class SkillRefreshCommand extends Command
{
    protected $signature = 'skill:refresh';

    protected $description = 'Check and render every skill as one generation';

    public function handle(SkillTablesExistenceCheck $tables, JournalCommandDispatcher $dispatchers): int
    {
        if (! $tables->exist()) {
            $this->error('The skills tables do not exist yet: run php artisan migrate first. Nothing was changed.');

            return self::FAILURE;
        }

        $refresh = $dispatchers->runAsJournal(CommandEntry::SkillRefresh, 'skill refresh', new RefreshSkillsCommand())->get();

        if ($refresh->failure !== null) {
            $this->error(
                "The skills could not be generated, the previous generation stays in use: {$refresh->failure}",
            );

            return self::FAILURE;
        }

        return $this->reportGeneration($refresh);
    }

    private function reportGeneration(RefreshResult $refresh): int
    {
        $this->line($refresh->isReused
            ? "Generation {$refresh->generationId} is unchanged."
            : "Generation {$refresh->generationId} is ready.");

        return self::SUCCESS;
    }
}
