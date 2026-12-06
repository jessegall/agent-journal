<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Inboxes\Commands\InstallInboxes\InstallInboxesCommand as InstallInboxes;
use Illuminate\Console\Command;

final class InstallInboxesCommand extends Command
{
    protected $signature = 'inboxes:install';

    protected $description = 'Install the inboxes Core needs: main and the source inboxes';

    public function handle(JournalCommandDispatcher $dispatchers): int
    {
        $dispatchers->runAsJournal(CommandEntry::HostControl, 'inbox install', new InstallInboxes());

        return self::SUCCESS;
    }
}
