<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Options\Option;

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
     * Where the tab of the actor of the filters stands; none for an actor who is no member.
     *
     * @var Option<float>
     */
    public Option $tabPosition { get; }

    /**
     * How many messages the actor of the filters has not read.
     *
     * @return int
     *
     * @throws RelationNotSelected when the count was not selected
     */
    public function unreadCount(): int;

    /**
     * The ids of the actors in the inbox.
     *
     * @return list<string>
     *
     * @throws RelationNotSelected when the members were not selected
     */
    public function memberActorIds(): array;
}
