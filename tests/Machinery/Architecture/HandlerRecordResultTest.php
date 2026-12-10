<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\HandlerStringResultScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A command handler answers with the record it made or resolved, never with that record's id as a string: the bus hands
 * its caller the record's identity. It fails on every place it finds.
 */
#[TimeLimit(seconds: 30, reason: 'It parses every PHP file of the app and the domains.')]
final class HandlerRecordResultTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/HandlerRecordResults';

    public function test_a_string_result_is_found_and_a_record_result_passes(): void
    {
        $found = array_keys(self::findingsIn([base_path(self::FIXTURES)]));

        $this->assertSame([
            self::fixtureFinding('StringResultHandler.php'),
            self::fixtureFinding('YieldedStringResultHandler.php'),
        ], $found);
    }

    public function test_no_handler_gives_a_string_result(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertNoResults(self::findingsIn($folders));
    }

    /**
     * @param  list<string>  $folders
     * @return array<string, int>
     */
    private static function findingsIn(array $folders): array
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(HandlerStringResultScan::class, $folders) as $path => $faults) {
            foreach ($faults as $fault) {
                $key = self::relativeOf($path).': '.$fault;
                $found[$key] = ($found[$key] ?? 0) + 1;
            }
        }

        ksort($found);

        return $found;
    }

    private static function relativeOf(string $path): string
    {
        $root = base_path().'/';

        return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
    }

    private static function fixtureFinding(string $file): string
    {
        return self::FIXTURES."/{$file}: ".HandlerStringResultScan::FAULT;
    }
}
