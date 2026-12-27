<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Automation\Contracts\PlaceAccess;
use Override;

/**
 * Desks at which nobody may write any more, in the place of DeskAccess.
 */
final readonly class ClosedDesks implements PlaceAccess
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
        return false;
    }
}
