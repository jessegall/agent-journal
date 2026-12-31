<?php

declare(strict_types=1);

namespace Tests\Fixtures\AffectedTests\DataSets;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/**
 * A test class with a test that runs once, one with named sets of data and one with numbered sets.
 */
abstract class NearCases extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function names(): array
    {
        return [
            'chats/{inbox}, more (1)' => ['chats'],
            'a.b' => ['a'],
        ];
    }

    public function test_alone(): void {}

    #[DataProvider('names')]
    public function test_names(string $name): void {}

    #[TestWith([1])]
    #[TestWith([2])]
    public function test_numbers(int $number): void {}
}
