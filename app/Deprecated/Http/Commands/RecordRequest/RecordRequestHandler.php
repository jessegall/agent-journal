<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Commands\RecordRequest;

use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Bus\Results\AfterCommit;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Events\PageDataChanged;
use App\Deprecated\Http\Models\RequestLogEntry;
use Generator;
use App\Deprecated\Http\Commands\RecordRequest\RecordRequestCommand;

/**
 * Writes the log entry, then tells the open request log page after the write commits.
 *
 * @deprecated
 */
final readonly class RecordRequestHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @return Generator<int, AfterCommit, mixed, void>
     */
    public function handle(RecordRequestCommand $command): Generator
    {
        RequestLogEntry::create($command->request);

        if (! $command->isLogRead) {
            yield $this->afterCommit(new PageDataChanged(PageData::RequestLog));
        }
    }
}
