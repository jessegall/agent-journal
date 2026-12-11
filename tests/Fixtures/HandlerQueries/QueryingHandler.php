<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerQueries;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Inboxes\Models\Inbox;
use App\Deprecated\Models\Support\JournalBuilder;

/**
 * A handler that starts a query on a model itself, in both ways the check knows.
 */
final class QueryingHandler implements CommandHandler
{
    /**
     * @return JournalBuilder<Inbox>
     */
    public function startByQuery(): JournalBuilder
    {
        return Inbox::query();
    }

    /**
     * @return JournalBuilder<Inbox>
     */
    public function startByStaticCall(): JournalBuilder
    {
        return Inbox::whereKey('none');
    }
}
