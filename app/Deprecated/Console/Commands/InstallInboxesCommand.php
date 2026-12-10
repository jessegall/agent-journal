<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Inboxes\Commands\InstallInboxes\InstallInboxesCommand as InstallInboxes;
use Illuminate\Console\Command;

/**
 * @deprecated
 */
final class InstallInboxesCommand extends Command
{
    protected $signature = 'inboxes:install';

    protected $description = 'Install the inboxes Core needs: main and the source inboxes';

    public function handle(JournalCommandDispatcher $dispatchers): int
    {
        $dispatchers->run('inbox install', new InstallInboxes());

        return self::SUCCESS;
    }
}
