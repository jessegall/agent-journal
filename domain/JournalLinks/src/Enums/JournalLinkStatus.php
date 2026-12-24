<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How the line to the other journal is. A link that ended never opens again.
 */
enum JournalLinkStatus: string
{
    use ComparesSelf;

    case Joining = 'joining';
    case Active = 'active';
    case Away = 'away';
    case Ended = 'ended';

    /**
     * Whether a link in this state may go to the other one.
     */
    public function canBecome(self $next): bool
    {
        return $next->isOneOf(...$this->nextStates());
    }

    /**
     * The states that may follow this one.
     *
     * @return list<self>
     */
    private function nextStates(): array
    {
        return match ($this) {
            self::Joining => [self::Active],
            self::Active => [self::Away, self::Ended],
            self::Away => [self::Active, self::Ended],
            self::Ended => [],
        };
    }
}
