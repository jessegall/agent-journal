<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Tests;

use App\Deprecated\Drivers\Contracts\DriverAdapterRegistry;
use App\Engine\Reflection\Reflector;
use Illuminate\Support\Str;
use PhpParser\Node\Attribute;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\EntryPoints\RouteEntryList;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsHook;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\Attributes\TestsMiddleware;
use Tests\Deprecated\Support\Entries\Attributes\TestsRead;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Entries\Contracts\NamesEntry;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Fixtures\TestNames\OrderedDispatchTest;
use Tests\Fixtures\TestNames\PostMessageTest;
use Tests\Fixtures\TestNames\WrongRouteTest;
use Tools\Refactoring\PHP\Tools\TestNamesAfterSubjects;

/**
 * Entry and machinery tests identify the class they exercise in both their class and file names. A file's facts are
 * its test classes with what each names; a route's or a hook's test name comes from the running application, so the
 * validator is built with them and judges a route or a hook only then.
 *
 * @extends ArchitectureValidator<array{class: string, name: string, file: string, entries: list<array{kind: string, key: string, name: string}>, machinery: list<string>}>
 */
final readonly class TestNameValidator extends ArchitectureValidator
{
    private const string TEST_SUFFIX = 'Test';

    private const string ATTRIBUTES = 'Tests\\Support\\Entries\\Attributes\\';

    // ----------[ Rule ]----------

    /**
     * @param  array<string, string>  $routeTests  the test class each route method's entry name is tested in
     * @param  array<string, string>  $adapterNames  the short class name of the adapter of each hook protocol
     */
    public function __construct(private array $routeTests = [], private array $adapterNames = []) {}

    public static function forEntries(RouteEntryList $entries, DriverAdapterRegistry $adapters): self
    {
        $routes = [];
        $names = [];

        foreach ($entries->methods() as $method) {
            $routes[$method->entryName()] = $method->testClass();
        }

        foreach ($adapters->all() as $adapter) {
            $names[$adapter::hookProtocol()] = class_basename($adapter);
        }

        return new self($routes, $names);
    }

    public function key(): string
    {
        return 'test-names:1';
    }

    public function paths(): array
    {
        return [base_path('tests'), base_path('domain')];
    }

    public function collect(ParsedFile $file): array
    {
        if (! self::namesTestAttribute($file)) {
            return [];
        }

        $facts = [];

        foreach ($file->classNames() as $class) {
            $fact = ParsedFile::isExistingClass($class) ? self::factOf(ParsedFile::reflectionOf($class), $file) : null;

            if ($fact !== null) {
                $facts[] = $fact;
            }
        }

        return $facts;
    }

    /**
     * The test classes named for something other than what they test, each by its file from the project.
     *
     * @param  array<string, list<array{class: string, name: string, file: string, entries: list<array{kind: string, key: string, name: string}>, machinery: list<string>}>>  $facts
     * @return array<string, string>
     */
    public function misnamed(array $facts): array
    {
        $misnamed = [];

        foreach ($facts as $path => $tests) {
            foreach ($tests as $test) {
                if ($this->isMisnamed($test)) {
                    $misnamed[str_replace(base_path().'/', '', $path)] = $test['class'];
                }
            }
        }

        asort($misnamed);

        return $misnamed;
    }

    /**
     * @param  array<string, list<array{class: string, name: string, file: string, entries: list<array{kind: string, key: string, name: string}>, machinery: list<string>}>>  $facts
     * @return list<string>
     */
    public function validate(array $facts): array
    {
        $lines = [];

        foreach ($this->misnamed($facts) as $file => $class) {
            $lines[] = "{$file}: {$class}";
        }

        return $lines;
    }

    public function message(): string
    {
        return 'Rename each after what it tests: php tools/refactor test-names-after-subjects --apply';
    }

    private static function namesTestAttribute(ParsedFile $file): bool
    {
        $attributes = NodeIndex::findInstanceOf($file->statements, Attribute::class);

        return array_any($attributes, fn (Attribute $attribute) => str_starts_with($attribute->name->toString(), self::ATTRIBUTES));
    }

    /**
     * @param  Reflector<object>  $type
     * @return array{class: string, name: string, file: string, entries: list<array{kind: string, key: string, name: string}>, machinery: list<string>}|null
     */
    private static function factOf(Reflector $type, ParsedFile $file): array|null
    {
        $entries = [];
        $machinery = [];

        foreach ($type->attributesImplementing(NamesEntry::class) as $entry) {
            $entries = [...$entries, ...self::entriesOf($entry)];
        }

        foreach ($type->attributes(TestsMachinery::class) as $entry) {
            $machinery[] = class_basename($entry->subject);
        }

        if ($entries === [] && $machinery === []) {
            return null;
        }

        return [
            'class' => $type->name(),
            'name' => $type->shortName(),
            'file' => basename($file->path, '.php'),
            'entries' => $entries,
            'machinery' => $machinery,
        ];
    }

    /**
     * The entry as a fact: a test name known now, a route to look up, or a hook to look up; none for an entry that
     * names no test.
     *
     * @return list<array{kind: string, key: string, name: string}>
     */
    private static function entriesOf(object $entry): array
    {
        return match (true) {
            $entry instanceof TestsCommand => [self::named(
                Str::replaceEnd('Command', '', class_basename($entry->command)).self::TEST_SUFFIX,
            )],
            $entry instanceof TestsState, $entry instanceof TestsRead,
            $entry instanceof TestsMiddleware, $entry instanceof TestsMcpTool => [self::named(
                class_basename($entry->entryName()).self::TEST_SUFFIX,
            )],
            $entry instanceof TestsRoute => [['kind' => 'route', 'key' => $entry->entryName(), 'name' => '']],
            $entry instanceof TestsHook => [['kind' => 'hook', 'key' => $entry->protocol, 'name' => $entry->moment->name]],
            default => [],
        };
    }

    /**
     * @return array{kind: string, key: string, name: string}
     */
    private static function named(string $name): array
    {
        return ['kind' => 'named', 'key' => '', 'name' => $name];
    }

    /**
     * @param  array{class: string, name: string, file: string, entries: list<array{kind: string, key: string, name: string}>, machinery: list<string>}  $test
     */
    private function isMisnamed(array $test): bool
    {
        foreach ($test['entries'] as $entry) {
            $expected = $this->expectedName($entry);

            if ($expected !== null && ($test['name'] !== $expected || $test['file'] !== $test['name'])) {
                return true;
            }
        }

        if ($test['machinery'] === []) {
            return false;
        }

        return $test['file'] !== $test['name']
            || ! str_ends_with($test['name'], self::TEST_SUFFIX)
            || ! self::startsWithAny($test['name'], $test['machinery']);
    }

    /**
     * @param  array{kind: string, key: string, name: string}  $entry
     */
    private function expectedName(array $entry): string|null
    {
        return match ($entry['kind']) {
            'named' => $entry['name'],
            'route' => $this->routeTests[$entry['key']] ?? null,
            default => $this->hookTestName($entry),
        };
    }

    /**
     * @param  array{kind: string, key: string, name: string}  $hook
     */
    private function hookTestName(array $hook): string|null
    {
        $adapter = $this->adapterNames[$hook['key']] ?? null;

        return $adapter === null ? null : $adapter.$hook['name'].self::TEST_SUFFIX;
    }

    /**
     * @param  list<string>  $subjects
     */
    private static function startsWithAny(string $name, array $subjects): bool
    {
        return array_any($subjects, fn (string $subject): bool => str_starts_with($name, $subject));
    }

    // ----------[ Tests ]----------

    /**
     * Entry and machinery tests identify the class they exercise in both their class and file names.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a test named for something else is listed and a well named one passes', ['tests/Deprecated/Fixtures/TestNames'], ['tests/Deprecated/Fixtures/TestNames/OrderedDispatchTest.php: Tests\Fixtures\TestNames\OrderedDispatchTest', 'tests/Deprecated/Fixtures/TestNames/PostMessageTest.php: Tests\Fixtures\TestNames\PostMessageTest']), new FixtureCase('every test of the project is named after what it tests', ['tests/Deprecated/Fixtures/TestNames'], ['tests/Deprecated/Fixtures/TestNames/OrderedDispatchTest.php: Tests\Fixtures\TestNames\OrderedDispatchTest', 'tests/Deprecated/Fixtures/TestNames/PostMessageTest.php: Tests\Fixtures\TestNames\PostMessageTest']), new FixtureCase('the tool leaves the fixtures with nothing to find', ['tests/Deprecated/Fixtures/TestNames'], ['tests/Deprecated/Fixtures/TestNames/OrderedDispatchTest.php: Tests\Fixtures\TestNames\OrderedDispatchTest', 'tests/Deprecated/Fixtures/TestNames/PostMessageTest.php: Tests\Fixtures\TestNames\PostMessageTest'])];
            }

            use RefreshHookDatabase;

            private const string FIXTURES = 'tests/Deprecated/Fixtures/TestNames';

            public function test_a_test_named_for_something_else_is_listed_and_a_well_named_one_passes(): void
            {
                $misnamed = $this->misnamedIn([base_path(self::FIXTURES)]);

                $this->assertSame(
                    [OrderedDispatchTest::class, PostMessageTest::class, WrongRouteTest::class],
                    array_values($misnamed),
                );
            }

            public function test_every_test_of_the_project_is_named_after_what_it_tests(): void
            {
                $this->assertNoResults(
                    $this->misnamedIn(self::foldersWithTests()),
                    ArchitectureTester::messageOf(TestNameValidator::class),
                );
            }

            public function test_the_tool_leaves_the_fixtures_with_nothing_to_find(): void
            {
                $tool = new TestNamesAfterSubjects(
                    $this->app->make(RouteEntryList::class),
                    $this->app->make(DriverAdapterRegistry::class),
                );

                $found = self::findingsAfterTool($tool, TestNameValidator::class, [self::FIXTURES]);

                $this->assertSame([], $found);
            }

            /**
             * @param  list<string>  $folders
             * @return array<string, string> full test names keyed by their file
             */
            private function misnamedIn(array $folders): array
            {
                $validator = TestNameValidator::forEntries(
                    $this->app->make(RouteEntryList::class),
                    $this->app->make(DriverAdapterRegistry::class),
                );

                return $validator->misnamed(ArchitectureTester::findingsByFile(TestNameValidator::class, $folders));
            }

            /**
             * @return list<string>
             */
            private static function foldersWithTests(): array
            {
                $coreFolders = DomainFileReader::foldersMatching(base_path('tests/*'));
                $domainFolders = DomainFileReader::foldersMatching(base_path('domain/*/tests/*'));
                $folders = [...$coreFolders, ...$domainFolders];

                return array_values(array_filter($folders, self::holdsTests(...)));
            }

            private static function holdsTests(string $folder): bool
            {
                return ! in_array(basename($folder), ['Fixtures', 'Support'], true);
            }
        };
    }
}
