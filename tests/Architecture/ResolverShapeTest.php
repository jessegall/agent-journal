<?php

declare(strict_types=1);

namespace Tests\Architecture;

use JsonException;
use Symfony\Component\Process\Process;
use Tests\Architecture\Support\ResolverShapeRule;
use Tests\Architecture\Support\ResolverShapeScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * How a model resolver is injected, used and defined: a class names the shape it reads, never calls a maker, a static
 * read or a hand-written scope, and a resolver keeps no method that takes a context or names a lock. What breaks a rule
 * today is listed in a baseline that only shrinks.
 */
#[TimeLimit(seconds: 60, reason: 'It parses every PHP file of the app and the domains.')]
final class ResolverShapeTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/ResolverShapes';

    private const string BASELINE = 'tests/Architecture/Support/resolver-shape-baseline.json';

    public function test_each_rule_is_found_in_the_fixture_and_a_rightly_shaped_class_passes(): void
    {
        $found = self::findingsIn([base_path(self::FIXTURES)]);
        $rules = array_values(array_unique(array_map(self::ruleOf(...), array_keys($found))));
        sort($rules);

        $this->assertSame(range(1, 14), $rules);
        $this->assertSame([], array_filter(array_keys($found), self::isRightlyShapedFixture(...)));
    }

    public function test_only_the_findings_in_the_baseline_break_a_rule(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertSame(self::baseline(), self::findingsIn($folders));
    }

    public function test_the_baseline_only_shrinks(): void
    {
        $committed = new Process(['git', 'show', 'HEAD:'.self::BASELINE], base_path());
        $committed->run();

        if (! $committed->isSuccessful()) {
            $this->markTestSkipped('The baseline has no committed version yet.');
        }

        $before = self::decoded($committed->getOutput());
        $added = [];

        foreach (self::baseline() as $finding => $count) {
            if ($count > ($before[$finding] ?? 0)) {
                $added[] = $finding;
            }
        }

        $this->assertNoResults($added, 'A resolver shape finding was added to the baseline: follow the rule it names.');
    }

    /**
     * Every finding as "path: rule n: what", counted.
     *
     * @param  list<string>  $folders
     * @return array<string, int>
     */
    private static function findingsIn(array $folders): array
    {
        $found = [];

        foreach (ScanCache::findingsInFolders(new ResolverShapeScan(), $folders) as $path => $facts) {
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
        preg_match('/: rule (\d+):/', $finding, $match);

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

    /**
     * @return array<string, int>
     */
    private static function baseline(): array
    {
        return self::decoded((string) file_get_contents(base_path(self::BASELINE)));
    }

    /**
     * @return array<string, int>
     */
    private static function decoded(string $json): array
    {
        try {
            $decoded = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }
}
