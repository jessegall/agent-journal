<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What can change in a shared chat, as the two journals call it.
 */
enum LinkChangeType: string
{
    use ComparesSelf;

    case Written = 'message.written';

    case Deleted = 'message.deleted';

    case ReactionAdded = 'reaction.added';

    case ReactionRemoved = 'reaction.removed';

    case Read = 'message.read';

    /**
     * Someone left: nothing comes after it.
     */
    case Ended = 'link.ended';

    /**
     * The types that say how the same message or reaction is now, so only the newest of them counts.
     *
     * @return list<self>
     */
    public function rivals(): array
    {
        return match ($this) {
            self::Written, self::Deleted => [self::Written, self::Deleted],
            self::ReactionAdded, self::ReactionRemoved => [self::ReactionAdded, self::ReactionRemoved],
            self::Read, self::Ended => [$this],
        };
    }
}
