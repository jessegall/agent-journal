<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use App\Support\Reflection\Reflector;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ChildCreationScan;
use Tests\Architecture\TestCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * A record that belongs to a parent is made only through the parent's generated relation API ($inbox->createMessage()):
 * a constructor that API calls is called nowhere else, apart from the record's own class.
 */
#[TimeLimit(seconds: 60, reason: 'It parses every PHP file of the app and the domains.')]
final class ChildCreationTest extends TestCase
{
    private const string FIXTURES = 'tests/Deprecated/Fixtures/ChildCreations';

    private const string FIX = 'Make each child through its parent\'s create method; php '
        .'php tools/refactor relation-traits --apply generates those methods:';

    public function test_a_child_made_outside_its_parents_api_is_found_and_a_constructor_the_api_never_calls_is_not(): void
    {
        $expected = [self::FIXTURES.'/Handlers/NoteWriter.php: makes Tests\Fixtures\ChildCreations\Models\Note::write'];

        $this->assertSame($expected, array_keys(self::findingsIn([base_path(self::FIXTURES)])));
    }

    public function test_no_code_makes_a_child_outside_its_parents_api(): void
    {
        $tests = array_values(
            array_diff(DomainFileReader::foldersMatching(base_path('tests/*')), [base_path('tests/Fixtures')]),
        );
        $folders = [app_path(), ...DomainFileReader::domainCode(), ...$tests];

        $findings = array_keys(self::findingsIn($folders));

        $this->assertSame([], $findings, self::FIX."\n".implode("\n", $findings));
    }

    /**
     * Every finding as "path: makes Class::constructor".
     *
     * @param  list<string>  $folders
     * @return array<string, int>
     */
    public static function findingsIn(array $folders): array
    {
        $scan = new ChildCreationScan();
        $generated = ArchitectureTester::findingsByFile($scan, DomainFileReader::generatedIn($folders));
        $callsIn = self::callsIn($generated);
        $constructors = array_filter(
            $callsIn,
            self::isDeclaredConstructor(...),
            ARRAY_FILTER_USE_BOTH,
        );
        $found = [];

        foreach (ArchitectureTester::findingsInFolders($scan, $folders) as $path => $facts) {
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
     * @param  array<array-key, list<string>>  $factsByFile
     * @return array<string, string>
     */
    private static function callsIn(array $factsByFile): array
    {
        $calls = [];

        foreach ($factsByFile as $facts) {
            foreach ($facts as $fact) {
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
    private static function isDeclaredConstructor(string $class, string $call): bool
    {
        $method = explode('::', $call)[1];

        if (! Reflector::isExistingClass($class)) {
            return false;
        }

        $reflected = Reflector::of($class);

        return $reflected->hasMethod($method) && $reflected->declaringClassOf($method) === $class;
    }

    private static function relativeOf(string $path): string
    {
        $root = base_path().'/';

        return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
    }
}
