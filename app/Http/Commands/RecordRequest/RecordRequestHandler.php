<?php

declare(strict_types=1);

namespace App\Http\Commands\RecordRequest;

use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Http\Enums\PageData;
use App\Http\Events\PageDataChanged;
use App\Http\Models\RequestLogEntry;
use Generator;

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
