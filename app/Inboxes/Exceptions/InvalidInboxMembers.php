<?php

declare(strict_types=1);

namespace App\Inboxes\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use RuntimeException;
use Throwable;

/**
 * Refuses an inbox's member set: an empty one, one that names an actor twice, an actor the journal does not know or
 * admit, the journal itself named by another actor, or a set its opener is not part of.
 */
final class InvalidInboxMembers extends RuntimeException implements CommandRefusal
{
    public static function distinctMembersRequired(): self
    {
        return new self('An inbox needs at least one member, and each member once.');
    }

    /**
     * An actor the journal does not know or admit, with the failure that refused it when there was one.
     */
    public static function unknownMember(string $actor, Throwable|null $cause = null): self
    {
        return new self("{$actor} cannot be a member of an inbox.", 0, $cause);
    }

    public static function openerNotAMember(): self
    {
        return new self('An inbox is opened only by one of its members.');
    }
}
