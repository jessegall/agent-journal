<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestCodePlaces;

use PHPUnit\Framework\Assert;

/**
 * A class of the running code that asserts with the test library.
 */
final class LampChecker
{
    /**
     * Asserts that the lamp burns.
     */
    public function assertBurns(bool $isOn): void
    {
        Assert::assertTrue($isOn);
    }
}
