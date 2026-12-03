<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Support\DomainRegistry;
use App\Support\Reflection\ReflectionCatalogue;
use Tests\Support\ScanCache\ScanCache;
use Tests\TestCase as BaseTestCase;

/**
 * The base of an architecture test that checks the whole project, so it boots every installed domain: their commands,
 * policies, listeners and morph types are all part of what it judges.
 */
abstract class TestCase extends BaseTestCase
{
    /**
     * The environment value an affected run names the changed files in, one path per line.
     */
    public const string CHANGED_FILES = 'ARCHITECTURE_CHANGED_FILES';

    /**
     * Fails on any finding; in an affected run only on the findings that name a changed file. A finding is a line of
     * a text, or an entry of a list.
     *
     * @param  string|array<array-key, mixed>  $results
     */
    protected function assertNoResults(string|array $results, string $message = ''): void
    {
        $changed = array_values(array_filter(explode("\n", (string) getenv(self::CHANGED_FILES))));

        if (is_string($results)) {
            $lines = array_filter(explode("\n", $results), fn (string $line) => self::namesAny($line, $changed));
            $this->assertSame('', $changed === [] ? $results : implode("\n", $lines), $message);

            return;
        }

        $kept = $changed === [] ? $results : array_filter(
            $results,
            fn (mixed $result, int|string $key) => self::namesAny((string) json_encode([$key, $result]), $changed),
            ARRAY_FILTER_USE_BOTH,
        );
        $this->assertSame([], $kept, $message);
    }

    /**
     * @param  list<string>  $paths
     */
    private static function namesAny(string $result, array $paths): bool
    {
        $result = str_replace('\\/', '/', $result);

        return array_any($paths, fn (string $path) => str_contains($result, $path));
    }

    protected static function bootedDomains(): array
    {
        return DomainRegistry::installedClasses(dirname(__DIR__, 2));
    }

    /**
     * Each architecture test reflects the whole project; what it kept is let go before the next test of the process.
     */
    protected function tearDown(): void
    {
        parent::tearDown();

        ReflectionCatalogue::forget();
        ScanCache::forget();
    }
}
