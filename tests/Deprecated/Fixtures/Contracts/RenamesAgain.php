<?php

declare(strict_types=1);

namespace Tests\Fixtures\Contracts;

/**
 * A transaction listener that renames the row again on every rename: a loop the drain stops.
 */
final readonly class RenamesAgain
{
    public function handle(RecordRenamed $event): void
    {
        RaisingRecord::query()->findOrFail($event->recordId)->rename($event->name);
    }
}
