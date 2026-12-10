<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use Tests\Architecture\Support\StaticFactoryScan;
use Tests\Architecture\TestCase;

/**
 * The scan finds a static factory called again with the same arguments in one function body and a static Reflector
 * call in an instance method of a class the container builds, and leaves alone other arguments, calls without
 * arguments, calls in a nested closure, a static method and a value object whose constructor hides no service.
 */
final class StaticFactoryScanTest extends TestCase
{
    public function test_each_planted_shape_is_found_and_each_look_alike_left_alone(): void
    {
        $fixture = 'tests/Deprecated/Fixtures/StaticFactories/StaticFactoryUse.php';
        $found = self::validatorFindings(StaticFactoryScan::class, [$fixture]);
        $results = array_merge([], ...array_values($found));

        $actual = array_map(fn (array $result) => [$result['line'], $result['call'], $result['reason']], $results);
        $this->assertSame(
            [
                [22, 'App\Support\Reflection\Reflector::of', StaticFactoryScan::INJECTABLE],
                [24, 'App\Support\Reflection\Reflector::of', StaticFactoryScan::INJECTABLE],
                [24, 'App\Support\Reflection\Reflector::of($this->name)', StaticFactoryScan::REPEATED],
            ],
            $actual,
        );
    }
}
