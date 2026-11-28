<?php

declare(strict_types=1);

namespace App\Inboxes\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use RuntimeException;

/**
 * Refuses a member set that is empty or names one actor twice.
 */
final class InvalidInboxMembers extends RuntimeException implements CommandRefusal
{
    public static function distinctMembersRequired(): self
    {
        return new self('An inbox needs at least one member, and each member once.');
    }
}
