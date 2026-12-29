<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Core\Inboxes\Models\InboxMember;
use Override;

/**
 * Which members of which inbox to read.
 *
 * @extends ResourceFilters<InboxMember>
 */
final readonly class InboxMemberFilters extends ResourceFilters
{
    /**
     * The members of the given inboxes.
     *
     * @param  string|list<string>  $inboxId
     * @return self
     */
    public static function inInbox(string|array $inboxId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->inInbox($inboxId));
    }

    /**
     * Keeps the named actors who can write in the inbox.
     *
     * @param  list<string>  $actorIds
     * @return self
     */
    public function writersAmong(array $actorIds): self
    {
        return $this->whereBounded(static fn (ModelQuery $query): ModelQuery => $query
            ->whereIn('actor_id', $actorIds)->withFullAccess());
    }

    /**
     * The one who joined first first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->joinedFirst());
    }
}
