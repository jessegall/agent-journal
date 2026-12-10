<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Inboxes\Commands\InstallInboxes\InstallInboxesCommand;
use Illuminate\Database\Seeder;

final class InboxesSeeder extends Seeder
{
    public function run(JournalCommandDispatcher $dispatchers): void
    {
        $dispatchers->run('inbox install', new InstallInboxesCommand());
    }
}
