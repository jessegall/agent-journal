<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Why this journal did not get in with an invite, in the words who tried it sees.
 */
enum JoinRefusal: string
{
    use ComparesSelf;

    case Used = 'used';
    case Cancelled = 'withdrawn';
    case Expired = 'expired';
    case NotFound = 'not_found';
    case NotPublic = 'not_public';
    case NotAccepted = 'not_accepted';
    case NewerVersion = 'newer_version';
    case NotReached = 'not_reached';

    /**
     * Whether it is a reason for which an invite opens nothing any more.
     */
    public function closesInvite(): bool
    {
        return $this->isOneOf(self::Used, self::Cancelled, self::Expired);
    }

    /**
     * Whether trying again cannot help. A journal that was not reached may have made the chat already, so the same key
     * is tried again.
     */
    public function isFinal(): bool
    {
        return $this->isNot(self::NotReached);
    }
}
