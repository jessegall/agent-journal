<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerQueries;

use App\Inboxes\Models\Inbox;
use App\Deprecated\Models\Support\JournalBuilder;

/**
 * A class that is no handler and starts a query.
 */
final class QueryingReader
{
    /**
     * @return JournalBuilder<Inbox>
     */
    public function startByQuery(): JournalBuilder
    {
        return Inbox::query();
    }
}
