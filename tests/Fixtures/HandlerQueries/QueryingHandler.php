<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerQueries;

use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Models\Inbox;

/**
 * A handler that starts a query on a model itself, in both ways the check knows.
 */
final class QueryingHandler implements CommandHandler
{
    public function startByQuery(): void
    {
        Inbox::query();
    }

    public function startByStaticCall(): void
    {
        Inbox::whereKey('none');
    }
}
