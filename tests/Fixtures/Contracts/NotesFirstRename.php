<?php

declare(strict_types=1);

namespace Tests\Fixtures\Contracts;

/**
 * A transaction listener that notes the row renamed first, raising a fact of its own.
 */
final readonly class NotesFirstRename
{
    public function handle(RecordRenamed $event): void
    {
        if ($event->name === 'first') {
            RaisingRecord::query()->findOrFail($event->recordId)->note();
        }
    }
}
