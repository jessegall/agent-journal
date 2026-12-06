<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Bus\Enums\CommandEntry;
use App\Bus\JournalCommandDispatcher;
use App\Records\Commands\InstallNumbers\InstallNumbersCommand as InstallNumbers;
use Illuminate\Console\Command;

final class InstallNumbersCommand extends Command
{
    protected $signature = 'numbers:install';

    protected $description = 'Create the global number group the journal numbers its records in';

    public function handle(JournalCommandDispatcher $dispatchers): int
    {
        $dispatchers->runAsJournal(CommandEntry::HostControl, 'number install', new InstallNumbers());
        $this->info('The journal number group is installed.');

        return self::SUCCESS;
    }
}
