<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\UncheckedOptionScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * An optional resolver is one whose class asks whether the record is there. A class that only reads the option with
 * get() treats the record as always there, so the resolver is a plain one and #[Optional] goes.
 */
#[TimeLimit(seconds: 30, reason: 'It parses every PHP file of the app and the domains.')]
final class UncheckedOptionTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/UncheckedOptions';

    public function test_an_option_only_read_with_get_is_found_and_a_checked_one_passes(): void
    {
        $found = self::findingsIn([base_path(self::FIXTURES)]);

        $this->assertSame([self::fixtureFinding('UncheckedNoteReader.php', 'note')], $found);
    }

    public function test_no_class_reads_an_optional_resolver_only_with_get(): void
    {
        $this->assertNoResults(self::findingsIn([app_path(), ...DomainFileReader::domainCode()]));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function findingsIn(array $folders): array
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(UncheckedOptionScan::class, $folders) as $path => $faults) {
            foreach ($faults as $fault) {
                $found[] = self::relativeOf($path).': '.$fault;
            }
        }

        sort($found);

        return $found;
    }

    private static function relativeOf(string $path): string
    {
        $root = base_path().'/';

        return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
    }

    private static function fixtureFinding(string $file, string $option): string
    {
        return self::FIXTURES."/{$file}: ".UncheckedOptionScan::faultOf($option);
    }
}
