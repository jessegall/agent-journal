<?php

declare(strict_types=1);

namespace Tests\Fixtures\Contracts;

use Tests\Fixtures\Modules\Notes\Exceptions\NoteQuotaReached;

/**
 * A transaction listener that refuses every rename, as a full quota would.
 */
final readonly class RefusesRename
{
    public function handle(RecordRenamed $event): void
    {
        throw NoteQuotaReached::forCaller();
    }
}
