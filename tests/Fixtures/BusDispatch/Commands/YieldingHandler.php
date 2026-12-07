<?php

declare(strict_types=1);

namespace Tests\Fixtures\BusDispatch\Commands;

use Generator;
use stdClass;

/**
 * A handler that yields what it sends: no finding.
 */
final readonly class YieldingHandler
{
    /**
     * @return Generator<int, stdClass, mixed, void>
     */
    public function handle(): Generator
    {
        yield new stdClass();
    }
}
