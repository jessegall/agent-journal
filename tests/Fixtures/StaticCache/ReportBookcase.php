<?php

declare(strict_types=1);

namespace Tests\Fixtures\StaticCache;

/**
 * A bookcase of reports that keeps them in static memory three ways, and one way that keeps nothing.
 */
final class ReportBookcase
{
    private const array SECTIONS = ['open', 'closed'];

    /**
     * @var array<string, string>
     */
    private static array $reports = [];

    private static int $reads = 0;

    public function reportOf(string $key): string
    {
        static $lastKey = null;
        $lastKey = $key;
        self::$reads++;

        return self::$reports[$key] ??= strtoupper($key);
    }

    /**
     * @return list<string>
     */
    public function sections(): array
    {
        return self::SECTIONS;
    }
}
