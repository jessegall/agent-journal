<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery;

use Generator;

/** A page listener that ends every fact in one broad page change: the scan names its yield line. */
final readonly class BroadPage
{
    /**
     * @param  list<string>  $userIds
     */
    public function handle(array $userIds): Generator
    {
        yield new PageChanged($userIds);
    }
}
