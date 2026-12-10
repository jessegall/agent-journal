<?php

declare(strict_types=1);

namespace Tests\Fixtures\ArchitectureTestsThroughValidators;

/**
 * A test that only asks a validator for its faults and asserts them.
 */
final class AsksAValidator
{
    public function test_it_asks_a_validator(): void
    {
        $faults = self::validatorFaults('SomeValidator', 'app');

        $this->assertSame('', $faults);
    }
}
