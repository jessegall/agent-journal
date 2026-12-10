<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverUse;

use App\Inboxes\Models\Inbox;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;

/**
 * Reads one inbox for each id, a query on every pass of the loop.
 */
final readonly class LoopReadHandler
{
    /**
     * @param  list<string>  $ids
     * @return list<Inbox>
     */
    public function inboxes(array $ids): array
    {
        $inboxes = [];

        foreach ($ids as $id) {
            $inboxes[] = InboxResolver::one($id)->locked()->resolve();
        }

        return $inboxes;
    }
}
