<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\RawLockScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A read locks its records only through the builder's locked() with a ReadLock: no code outside the builder writes a
 * lock clause of its own.
 */
#[TimeLimit(seconds: 30, reason: 'It parses every PHP file of the app and the domains.')]
final class RawLockTest extends TestCase
{
    private const string BUILDER_FOLDER = 'app/Models/Support/';

    public function test_a_raw_lock_clause_is_found_and_a_cache_lock_is_not(): void
    {
        $found = ArchitectureTester::findingsInFolders(RawLockScan::class, [base_path('tests/Fixtures/RawLocks')]);

        $this->assertSame([16, 17], array_values($found)[0]);
    }

    public function test_no_code_outside_the_builder_locks_with_a_raw_clause(): void
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(RawLockScan::class, [app_path(), ...DomainFileReader::domainCode()]) as $path => $lines) {
            $relative = self::relativeOf($path);

            if (! str_starts_with($relative, self::BUILDER_FOLDER)) {
                array_push($found, ...array_map(fn (int $line) => "{$relative}:{$line}", $lines));
            }
        }

        $this->assertNoResults($found, 'Lock through locked() with a ReadLock.');
    }

    private static function relativeOf(string $path): string
    {
        $root = base_path().'/';

        return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
    }
}
