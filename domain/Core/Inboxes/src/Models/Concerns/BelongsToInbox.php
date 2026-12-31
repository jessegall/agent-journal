<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Models\Concerns;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * The scopes that keep the children of one inbox, or of the inboxes an actor is in.
 */
trait BelongsToInbox
{
    /**
     * Keeps the records of the inbox, or of any of them.
     *
     * @param  Builder<static>  $query
     * @param  string|list<string>  $inboxId
     */
    #[Scope]
    protected function inInbox(Builder $query, string|array $inboxId): void
    {
        $query->whereIn($this->qualifyColumn('inbox_id'), (array) $inboxId);
    }

    /**
     * Keeps the records of the inboxes the actor is a member of.
     *
     * @param  Builder<static>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function inInboxOf(Builder $query, Actor $actor): void
    {
        $query->whereIn($this->qualifyColumn('inbox_id'), Inbox::query()->withMember($actor)->select('id'));
    }
}
