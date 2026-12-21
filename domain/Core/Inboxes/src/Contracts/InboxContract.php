<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;

/**
 * An inbox as other domains get it.
 */
interface InboxContract extends ApiRecord
{
    /**
     * The name of the conversation.
     */
    public string $label { get; }

    /**
     * Whether it is in the archive, out of the list of active ones.
     */
    public bool $isArchived { get; }

    /**
     * How many messages the actor of the filters has not read.
     *
     * @return int
     *
     * @throws RelationNotSelected when the count was not selected
     */
    public function unreadCount(): int;

    /**
     * Where the actor's tab of the inbox stands; none when the actor is no member.
     *
     * @return Option<float>
     *
     * @throws RelationNotSelected when the tab position was not selected
     */
    public function tabPosition(): Option;

    /**
     * Whether the actor pinned its tab of the inbox.
     *
     * @return bool
     *
     * @throws RelationNotSelected when the pinned tab was not selected
     */
    public function isPinned(): bool;

    /**
     * Whether the inbox is one of the actor's favorites.
     *
     * @return bool
     *
     * @throws RelationNotSelected when the favorite was not selected
     */
    public function isFavorite(): bool;

    /**
     * When the actor joined this inbox, if they are a member.
     *
     * @return Option<Carbon>
     *
     * @throws RelationNotSelected when the members were not selected
     */
    public function joinedAtOf(string $actorId): Option;

    /**
     * The ids of the actors in the inbox.
     *
     * @return list<string>
     *
     * @throws RelationNotSelected when the members were not selected
     */
    public function memberActorIds(): array;
}
