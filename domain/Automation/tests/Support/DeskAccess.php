<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\Attributes\ForRecord;
use Domain\Automation\Contracts\PlaceAccess;
use Override;
use Tests\Fixtures\DockCards\Bookmark;

/**
 * Who may use the desk of a test: a bookmark whose id is the actor who writes at it. Everyone may read at it.
 */
#[ForRecord(Bookmark::class)]
final readonly class DeskAccess implements PlaceAccess
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mayRead(Actor $actor, string $recordId): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mayWrite(Actor $actor, string $recordId): bool
    {
        return $actor->actorId() === $recordId;
    }
}
