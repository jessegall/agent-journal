<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OptionComparisons;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use PHPUnit\Framework\TestCase;

/**
 * A lamp test that compares its shade with an empty Option, and one that asks it.
 */
final class Lamp extends TestCase
{
    public function hasNoShade(Option $shade): bool
    {
        return Option::isNone($shade);
    }

    public function hasShade(Option $shade): bool
    {
        return !Option::isNone($shade);
    }

    public function test_the_lamp_has_no_shade(Option $shade): void
    {
        $this->assertTrue(Option::isNone($shade));
    }

    public function isBare(Option $shade): bool
    {
        return $shade->isEmpty();
    }
}
