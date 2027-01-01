<?php

declare(strict_types=1);

namespace Tests\Fixtures\BackgroundWork;

/**
 * How often the work ran and was ended, for a test to read.
 */
final class WorkCounts
{
    public int $rounds = 0;

    public int $ends = 0;

    /**
     * Whether public links were on in the last round.
     */
    public bool $hasLinks = false;
}
