<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignSubjects\Domain\Zebras;

/**
 * Stripes that are stable, an ordinary word here.
 */
final class StableStripes
{
    public string $stable = 'stables';

    public function stableOf(string $stable): string
    {
        $stables = [$stable];

        return __('zebras.stable').implode(' ', $stables);
    }
}
