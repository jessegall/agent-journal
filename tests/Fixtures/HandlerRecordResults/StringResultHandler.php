<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerRecordResults;

/**
 * Answers with the id of what it made, which the check refuses.
 */
final class StringResultHandler
{
    public function handle(): string
    {
        return 'id';
    }
}
