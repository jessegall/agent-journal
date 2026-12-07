<?php

declare(strict_types=1);

namespace Tests\Fixtures\PermissionChecks;

use App\Actors\ActorReference;

/**
 * Answers a value from who wrote something, and refuses no one: no finding.
 */
final readonly class AuthorGrouper
{
    public function groupOf(ActorReference $author, ActorReference $latestAuthor, int $latestGroup): int
    {
        if ($latestAuthor->isSameAs($author)) {
            return $latestGroup;
        }

        return $latestGroup + 1;
    }
}
