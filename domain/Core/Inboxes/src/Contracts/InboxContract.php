<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Enums\InboxAccess;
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
     * How often it was given another name.
     */
    public int $labelRevision { get; }

    /**
     * Until when another name is being made for it; none once it has one.
     *
     * @var Option<Carbon>
     */
    public Option $namingUntil { get; }

    /**
     * Whether another name is being made for it now.
     */
    public function isNaming(): bool;

    /**
     * Whether it is in the archive, out of the list of active ones.
     */
    public bool $isArchived { get; }

    /**
     * Whether it stands in the lists; false while a running extension keeps it out of them.
     */
    public function isListed(): bool;

    /**
     * The person the chat is for, who alone changes its settings; none for a chat without an owner.
     *
     * @var Option<string>
     */
    public Option $ownerActorId { get; }

    /**
     * How many messages the actor of the filters has not read.
     *
     * @return int
     *
     * @throws RelationNotSelected when the count was not selected
     */
    public function unreadCount(): int;

    /**
     * When something was last written in it, or when it was created while it holds no message.
     *
     * @return Carbon
     *
     * @throws RelationNotSelected when the time was not selected
     */
    public function lastWrittenAt(): Carbon;

    /**
     * When the actor joined this inbox, if they are a member.
     *
     * @param  string  $actorId
     * @return Option<Carbon>
     *
     * @throws RelationNotSelected when the members were not selected
     */
    public function joinedAtOf(string $actorId): Option;

    /**
     * The actor's access as a member. None when the actor is not in the inbox.
     *
     * @param  string  $actorId
     * @return Option<InboxAccess>
     *
     * @throws RelationNotSelected when the members were not selected
     */
    public function memberAccessOf(string $actorId): Option;

    /**
     * The ids of the actors in the inbox.
     *
     * @return list<string>
     *
     * @throws RelationNotSelected when the members were not selected
     */
    public function memberActorIds(): array;
}
