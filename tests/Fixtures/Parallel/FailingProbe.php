<?php

declare(strict_types=1);

namespace Tests\Fixtures\Parallel;

use PHPUnit\Framework\TestCase;

/**
 * One test that passes and one that fails, run beside the crashing probe.
 */
final class FailingProbe extends TestCase
{
    public function test_it_passes(): void
    {
        $this->assertSame(2, intdiv(4, 2));
    }

    public function test_it_fails(): void
    {
        $this->assertSame(1, 2);
    }
}
