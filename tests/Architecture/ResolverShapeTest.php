<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ResolverShapeRule;
use Tests\Architecture\Support\ResolverShapeScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * How a model resolver is injected, used and defined: a class names what each resolves as, never calls a maker, a
 * static read or a hand-written scope, and a resolver keeps no method that takes a context or names a lock. It fails on
 * every place it finds.
 */
#[TimeLimit(seconds: 60, reason: 'It parses every PHP file of the app and the domains.')]
final class ResolverShapeTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/ResolverShapes';

    private const string LIST = 'Move each read onto a resolver property (.ai/guidelines/reading-records.md); '
        .'php tools/refactoring/resolver-shapes.php prints how many are left.';

    public function test_each_rule_is_found_in_the_fixture_and_a_rightly_shaped_class_passes(): void
    {
        $found = self::findingsIn([base_path(self::FIXTURES)]);
        $rules = array_values(array_unique(array_map(self::ruleOf(...), array_keys($found))));
        sort($rules);

        $this->assertSame(range(1, 18), $rules);
        $this->assertSame([], array_filter(array_keys($found), self::isRightlyShapedFixture(...)));
    }

    public function test_no_resolver_use_breaks_a_rule(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertNoResults(self::findingsIn($folders), self::LIST);
    }

    /**
     * Every finding as "path: shape n: what", counted.
     *
     * @param  list<string>  $folders
     * @return array<string, int>
     */
    private static function findingsIn(array $folders): array
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(ResolverShapeScan::class, $folders) as $path => $facts) {
            foreach (ResolverShapeRule::faultsOf($facts) as $fault) {
                $key = self::relativeOf($path).': '.$fault;
                $found[$key] = ($found[$key] ?? 0) + 1;
            }
        }

        ksort($found);

        return $found;
    }

    private static function ruleOf(string $finding): int
    {
        preg_match('/: shape (\d+):/', $finding, $match);

        return (int) ($match[1] ?? 0);
    }

    private static function isRightlyShapedFixture(string $finding): bool
    {
        return str_contains($finding, '/RightlyShaped');
    }

    private static function relativeOf(string $path): string
    {
        $root = base_path().'/';

        return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
    }
}
