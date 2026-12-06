<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Bus\Enums\CommandEntry;
use App\Bus\JournalCommandDispatcher;
use App\Processes\Commands\CatchUpLiveReaders\CatchUpLiveReadersCommand;
use Illuminate\Console\Command;

/**
 * Reads on every recently written output whose live reader may have missed a chunk, so a lost last chunk is read
 * within the minute.
 */
final class ProcessCatchUpReadersCommand extends Command
{
    protected $signature = 'process:catch-up-readers';

    protected $description = 'Read on every recently written output whose live reader may have missed a chunk';

    public function handle(JournalCommandDispatcher $dispatchers): int
    {
        $looked = $dispatchers->runAsJournal(
            CommandEntry::HostControl,
            'process catch-up readers',
            new CatchUpLiveReadersCommand(),
        )->get();

        $this->line("{$looked} written parts read on.");

        return self::SUCCESS;
    }
}
