<?php

declare(strict_types=1);

namespace Tests\Fixtures\MethodDescriptions;

use Override;

/**
 * A cupboard on a wall: it fills in the described count of shelves, and adds a count of its own without a description.
 */
final class WallCupboard extends Cupboard
{
    #[Override]
    public function shelves(): int
    {
        return 3;
    }

    public function doors(): int
    {
        return 2;
    }
}
