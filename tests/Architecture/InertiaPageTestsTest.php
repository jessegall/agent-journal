<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Symfony\Component\Finder\Finder;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\InertiaHeaderScan;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * Rule 142: a test reaches an Inertia page through assertInertia and its reloads, never through headers it builds.
 */
final class InertiaPageTestsTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/NativeDelivery/PageTests';

    /**
     * The text of a test that may name an Inertia header; only such a test is parsed.
     */
    private const string NAMES_A_HEADER = '/x-inertia|Support\\\\Header/i';

    public function test_no_test_builds_an_inertia_header_by_hand(): void
    {
        $tests = Finder::create()->files()->name('*.php')
            ->in([base_path('tests'), ...DomainFileReader::domainFolders('tests')])
            ->exclude(['Architecture', 'Fixtures'])
            ->contains(self::NAMES_A_HEADER);
        $paths = array_map(fn ($test) => $test->getPathname(), iterator_to_array($tests, false));

        $this->assertNoResults(self::scan($paths));
    }

    public function test_a_hand_built_header_is_found_at_its_line(): void
    {
        $this->assertSame(
            implode("\n", [
                self::FIXTURES.'/HandBuiltHeader.php:16',
                self::FIXTURES.'/HandBuiltHeader.php:17',
                self::FIXTURES.'/HandBuiltHeader.php:24',
            ]),
            self::scan([base_path(self::FIXTURES.'/HandBuiltHeader.php')]),
        );
    }

    public function test_a_native_reload_has_no_finding(): void
    {
        $this->assertSame('', self::scan([base_path(self::FIXTURES.'/NativeReload.php')]));
    }

    /** @param list<string> $paths */
    private static function scan(array $paths): string
    {
        $findings = ArchitectureTester::findingsByFile(new InertiaHeaderScan(), $paths);

        return str_replace(base_path().'/', '', self::faultLines($findings));
    }
}
