<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Bus\JournalCommandDispatcher;
use App\Deprecated\Records\Commands\InstallNumbers\InstallNumbersCommand as InstallNumbers;
use Illuminate\Console\Command;

/**
 * @deprecated
 */
final class InstallNumbersCommand extends Command
{
    protected $signature = 'numbers:install';

    protected $description = 'Create the global number group the journal numbers its records in';

    public function handle(JournalCommandDispatcher $dispatchers): int
    {
        $dispatchers->run('number install', new InstallNumbers());
        $this->info('The journal number group is installed.');

        return self::SUCCESS;
    }
}
