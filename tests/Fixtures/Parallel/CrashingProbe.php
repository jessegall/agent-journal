<?php

declare(strict_types=1);

namespace Tests\Fixtures\Parallel;

use PHPUnit\Framework\TestCase;

/**
 * Ends its worker's PHP process with a fatal error, as a fixture with an incompatible signature does.
 */
final class CrashingProbe extends TestCase
{
    public function test_the_worker_dies(): void
    {
        eval('class CrashingProbeParent { public function size(): int { return 1; } } class CrashingProbeChild extends CrashingProbeParent { public function size(): string { return ""; } }');

        $this->addToAssertionCount(1);
    }
}
