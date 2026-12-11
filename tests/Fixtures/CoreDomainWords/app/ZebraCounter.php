<?php

declare(strict_types=1);

namespace Tests\Fixtures\CoreDomainWords\App;

/**
 * Counts what an agent stored, such as the zebras beside the giraffes.
 */
final class Counter
{
    public function zebraCount(): string
    {
        return 'Count the giraffes';
    }
}
