<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support;

/**
 * Fixed record ids for tests, written as ULIDs: TestId::of(1) is the same valid ULID in every test, so a test can name
 * agent 1 or session 10 as before.
 */
final class TestId
{
    public static function of(int $number): string
    {
        return sprintf('01jd8x0g9m3qz6v4k2%08d', $number);
    }
}
