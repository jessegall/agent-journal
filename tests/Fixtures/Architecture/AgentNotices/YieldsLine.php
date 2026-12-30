<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\AgentNotices;

use App\Engine\States\WakeLine;
use Generator;

/**
 * A state method that gives its agent a line, which is fine.
 */
final readonly class YieldsLine
{
    /**
     * @return Generator<int, WakeLine>
     */
    public function onSomething(): Generator
    {
        yield new WakeLine('something', 'Look.');
    }
}
