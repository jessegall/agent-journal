<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Inboxes\Commands\InstallInboxes\InstallInboxesCommand;
use Illuminate\Database\Seeder;

final class InboxesSeeder extends Seeder
{
    public function run(JournalCommandDispatcher $dispatchers): void
    {
        $dispatchers->runAsJournal(CommandEntry::HostControl, 'inbox install', new InstallInboxesCommand());
    }
}
