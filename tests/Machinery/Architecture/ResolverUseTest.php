<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ResolverUseScan;
use Tests\Fixtures\ResolverUse\LoopReadHandler;
use Tests\Fixtures\ResolverUse\UnconsumedReadHandler;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A resolver's record is used where it is read: no resolve() whose result is thrown away, and no static resolver read
 * inside a loop, which runs a query on every pass. It fails on every place it finds.
 */
#[TimeLimit(seconds: 45, reason: 'It parses every PHP file of the app and the domains.')]
final class ResolverUseTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/ResolverUse';

    public function test_a_thrown_away_resolve_and_a_read_in_a_loop_are_found_and_a_used_read_is_not(): void
    {
        $this->assertSame([
            self::entryOf(LoopReadHandler::class, ResolverUseScan::READ_IN_LOOP),
            self::entryOf(UnconsumedReadHandler::class, ResolverUseScan::UNCONSUMED),
        ], self::findingsIn([base_path(self::FIXTURES)]));
    }

    public function test_no_resolver_read_goes_wrong(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertNoResults(self::findingsIn($folders));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function findingsIn(array $folders): array
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(ResolverUseScan::class, $folders) as $findings) {
            foreach ($findings as $finding) {
                $found[] = self::entryOf($finding['class'], $finding['shape']);
            }
        }

        sort($found);

        return $found;
    }

    /**
     * How a finding is listed: its class and its shape.
     */
    private static function entryOf(string $class, string $shape): string
    {
        return "{$class}: {$shape}";
    }
}
