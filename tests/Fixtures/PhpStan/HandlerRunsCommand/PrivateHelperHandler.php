<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan\HandlerRunsCommand;

use App\Accounts\Enums\CommandEntry;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\JournalCommands;

final readonly class PrivateHelperHandler implements CommandHandler
{
    public function __construct(private JournalCommands $journal) {}

    public function handle(Command $child): mixed
    {
        return $this->runChild($child);
    }

    private function runChild(Command $child): mixed
    {
        return $this->journal->runAsJournal(CommandEntry::HostControl, 'fixture', $child);
    }
}
