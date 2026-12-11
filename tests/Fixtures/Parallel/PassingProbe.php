<?php

declare(strict_types=1);

namespace Tests\Fixtures\Parallel;

use PHPUnit\Framework\TestCase;

/**
 * A test that passes, run beside the crashing probe.
 */
final class PassingProbe extends TestCase
{
    public function test_it_passes(): void
    {
        $this->assertSame(2, intdiv(4, 2));
    }
}
