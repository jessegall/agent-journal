<?php

declare(strict_types=1);

namespace App\Http\Live;

use LogicException;

/**
 * A page listens to all events of a group that is only broadcast at the records they happen in, so it would never be
 * read again.
 */
final class RecordScopedGroup extends LogicException
{
    /**
     * Refuses to listen for the whole group.
     */
    public static function listenedToAsAWhole(string $group): self
    {
        return new self("{$group} is only broadcast at the records its events happen in. Name one of those records.");
    }
}
