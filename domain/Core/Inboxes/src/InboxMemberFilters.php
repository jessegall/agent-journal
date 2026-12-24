<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Core\Inboxes\Models\InboxMember;

/**
 * Which members of which inbox to read.
 *
 * @extends ResourceFilters<InboxMember>
 */
final readonly class InboxMemberFilters extends ResourceFilters
{
    /**
     * The members of the inbox, the one who joined first first.
     */
    public static function inInbox(string $inboxId): self
    {
        return new self()
            ->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->inInbox($inboxId))
            ->inOrder(static fn (ModelQuery $query): ModelQuery => $query->joinedFirst());
    }
}
