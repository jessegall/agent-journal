<?php

declare(strict_types=1);

namespace App\Skills\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Bus\Enums\CommandEntry;
use App\Bus\JournalCommands;
use App\Skills\Commands\RefreshSkills\RefreshSkillsCommand;
use App\Skills\Events\SkillsChanged;

/**
 * After a stored skill changed and its transaction committed, the journal refreshes the catalogue as itself into one
 * generation. It changes no session and writes no file.
 */
final readonly class RefreshOnSkillsChanged implements Listener
{
    public function __construct(
        private JournalCommands $dispatchers,
    ) {}

    public function handle(SkillsChanged $event): void
    {
        $this->dispatchers->runAsJournal(CommandEntry::SkillRefresh, 'skill refresh', new RefreshSkillsCommand());
    }
}
