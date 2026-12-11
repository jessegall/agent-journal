<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\GuidelineCode;

use Countable;

/**
 * A counter a guideline shows.
 */
final class Sample implements Countable
{
    public function count(): int
    {
        return 3;
    }
}
