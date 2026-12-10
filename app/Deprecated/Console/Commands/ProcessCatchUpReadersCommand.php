<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Bus\JournalCommandDispatcher;
use App\Deprecated\Processes\Commands\ReadMissedOutputChunks\ReadMissedOutputChunksCommand;
use Illuminate\Console\Command;

/**
 * Reads on every recently written output whose live reader may have missed a chunk, so a lost last chunk is read
 * within the minute.
 *
 * @deprecated
 */
final class ProcessCatchUpReadersCommand extends Command
{
    protected $signature = 'process:catch-up-readers';

    protected $description = 'Read on every recently written output whose live reader may have missed a chunk';

    public function handle(JournalCommandDispatcher $dispatchers): int
    {
        $looked = $dispatchers->run('process catch-up readers', new ReadMissedOutputChunksCommand())->get();

        $this->line("{$looked} written parts read on.");

        return self::SUCCESS;
    }
}
