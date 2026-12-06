<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerQueries;

use App\Bus\Attributes\QueriesModelDirectly;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Models\Inbox;
use App\Support\Eloquent\JournalBuilder;

/**
 * A handler marked as still starting a query itself.
 */
#[QueriesModelDirectly]
final class MarkedHandler implements CommandHandler
{
    /**
     * @return JournalBuilder<Inbox>
     */
    public function startByQuery(): JournalBuilder
    {
        return Inbox::query();
    }
}
