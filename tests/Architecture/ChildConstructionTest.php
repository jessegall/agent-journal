<?php

declare(strict_types=1);

namespace Tests\Architecture;

use ReflectionMethod;
use Tests\Architecture\Support\ChildConstructionScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A record that belongs to a parent is made only through the parent's generated relation API ($inbox->createMessage()):
 * a constructor that API calls is called nowhere else, apart from the record's own class.
 */
#[TimeLimit(seconds: 60, reason: 'It parses every PHP file of the app and the domains.')]
final class ChildConstructionTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/ChildConstructions';

    public function test_a_child_made_outside_its_parents_api_is_found_and_a_constructor_the_api_never_calls_is_not(): void
    {
        $expected = [self::FIXTURES.'/Handlers/NoteWriter.php: makes Tests\Fixtures\ChildConstructions\Models\Note::write'];

        $this->assertSame($expected, array_keys(self::findingsIn([base_path(self::FIXTURES)])));
    }

    public function test_no_code_makes_a_child_outside_its_parents_api(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode(), base_path('tests')];
        $found = array_filter(self::findingsIn($folders), self::isOutsideFixtures(...), ARRAY_FILTER_USE_KEY);

        $this->assertSame([], array_keys($found));
    }

    /**
     * Every finding as "path: makes Class::constructor".
     *
     * @param  list<string>  $folders
     * @return array<string, int>
     */
    public static function findingsIn(array $folders): array
    {
        $scan = new ChildConstructionScan();
        $generated = ScanCache::findingsByFile($scan, DomainFileReader::generatedIn($folders));
        $constructors = array_filter(self::callsIn($generated), self::isOwnConstructor(...), ARRAY_FILTER_USE_BOTH);
        $found = [];

        foreach (ScanCache::findingsInFolders($scan, $folders) as $path => $facts) {
            foreach (array_intersect_key(self::callsIn([$facts]), $constructors) as $call => $class) {
                if (! in_array("declares:{$class}", $facts, true)) {
                    $found[self::relativeOf($path).": makes {$call}"] = 1;
                }
            }
        }

        ksort($found);

        return $found;
    }

    /**
     * The static calls the files make, as "Class::name" to its class.
     *
     * @param  array<array-key, list<string>>  $facts
     * @return array<string, string>
     */
    private static function callsIn(array $facts): array
    {
        $calls = [];

        foreach ($facts as $said) {
            foreach ($said as $fact) {
                if (str_starts_with($fact, 'call:')) {
                    $call = substr($fact, strlen('call:'));
                    $calls[$call] = explode('::', $call)[0];
                }
            }
        }

        return $calls;
    }

    /**
     * Whether the call is to a constructor the record's own class declares, not one it inherits, such as query().
     */
    private static function isOwnConstructor(string $class, string $call): bool
    {
        $method = explode('::', $call)[1];

        return method_exists($class, $method) && new ReflectionMethod($class, $method)->getDeclaringClass()->getName() === $class;
    }

    private static function isOutsideFixtures(string $finding): bool
    {
        return ! str_starts_with($finding, 'tests/Fixtures/');
    }

    private static function relativeOf(string $path): string
    {
        $root = base_path().'/';

        return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
    }
}
