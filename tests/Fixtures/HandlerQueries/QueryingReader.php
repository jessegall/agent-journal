<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerQueries;

use App\Inboxes\Models\Inbox;

/**
 * A class that is no handler and starts a query.
 */
final class QueryingReader
{
    public function startByQuery(): void
    {
        Inbox::query();
    }
}
