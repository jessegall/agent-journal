<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use App\Domains\DomainEntry;
use App\Domains\DomainRegistry;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\NamesUsedAnywhere;
use Tests\Architecture\Support\NameUse;
use Tests\Architecture\Support\ProjectRootList;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Tests point the way the code does: a test of the tests folder names no domain, and a domain's test, kept in its own
 * tests folder, names only its own domain and the domains it requires. The architecture suite and its fixtures read the
 * whole project, so they stay out of the scan. Each fault is "path:line text", the path from the root.
 *
 * @extends ArchitectureValidator<NameUse>
 */
final readonly class TestsBoundaryValidator extends ArchitectureValidator
{
    private const string DOMAIN_NAME = '/^\\\\?Domain\\\\([A-Z][A-Za-z0-9]*)\\\\/';

    private const string DOMAIN_TEST_PATH = '#^domain/([A-Z][A-Za-z0-9]*)/tests/#';

    /**
     * The folders of the tests folder that the architecture suite and its fixtures hold.
     */
    private const array LEFT_OUT = ['Architecture', 'Fixtures'];

    private NamesUsedAnywhere $names;

    // ----------[ Rule ]----------

    /**
     * @param  string|null  $root  the folder the paths of the faults count from; the project when none
     * @param  array<string, list<string>>|null  $requirements  each installed domain's name with the names it
     *                                                          requires, a namespace under Domain that no installed
     *                                                          domain owns is none; the installed domains when none
     */
    public function __construct(private string|null $root = null, private array|null $requirements = null)
    {
        $this->names = new NamesUsedAnywhere(ProjectRootList::fromComposer(base_path('composer.json')));
    }

    public function key(): string
    {
        return 'tests-boundary:1-'.$this->names->key();
    }

    public function paths(): array
    {
        $tests = array_filter(ParsedFile::filesMatching(base_path('tests/*')), self::isKept(...));

        return [...$tests, ...ParsedFile::filesMatching(base_path('domain/*/tests'))];
    }

    public function collect(ParsedFile $file): array
    {
        return $this->names->collect($file);
    }

    /**
     * @param  array<string, list<NameUse>>  $facts
     * @return list<string>
     */
    public function validate(array $facts): array
    {
        $root = $this->root ?? base_path();
        $requirements = $this->requirements ?? self::installedRequirements();
        $faults = [];

        foreach (array_merge([], ...array_values($facts)) as $use) {
            $fault = $this->faultOf($use, $root, $requirements);

            if ($fault !== null) {
                $faults[$fault] = true;
            }
        }

        $found = array_keys($faults);
        sort($found);

        return $found;
    }

    public function message(): string
    {
        return 'Move each test into the tests folder of the domain it tests, or name only what its domain requires.';
    }

    private static function isKept(string $path): bool
    {
        return ! in_array(basename($path), self::LEFT_OUT, true);
    }

    /**
     * @param  array<string, list<string>>  $requirements
     */
    private function faultOf(NameUse $use, string $root, array $requirements): string|null
    {
        if (self::regexMatch(self::DOMAIN_NAME, $use->name, $named) !== 1) {
            return null;
        }

        $path = substr($use->file, strlen($root) + 1);
        $owner = $named[1];

        if (! array_key_exists($owner, $requirements)) {
            return null;
        }

        if (self::regexMatch(self::DOMAIN_TEST_PATH, $path, $holder) !== 1) {
            return "{$path}:{$use->line} names the {$owner} domain outside its tests folder";
        }

        if ($owner === $holder[1] || in_array($owner, $requirements[$holder[1]], true)) {
            return null;
        }

        return "{$path}:{$use->line} names the {$owner} domain, which {$holder[1]} does not require";
    }

    /**
     * @return array<string, list<string>>
     */
    private static function installedRequirements(): array
    {
        $entries = DomainRegistry::from(DomainRegistry::installedClasses(base_path()))->all();
        $names = [];

        foreach ($entries as $entry) {
            $names[$entry->className()] = substr($entry->namespace, strlen('Domain\\'));
        }

        $requirements = [];

        foreach ($entries as $entry) {
            $requirements[$names[$entry->className()]] = self::requiredNamesOf($entry, $names);
        }

        return $requirements;
    }

    /**
     * @param  array<string, string>  $names  each installed domain's name by its class
     * @return list<string>
     */
    private static function requiredNamesOf(DomainEntry $entry, array $names): array
    {
        $required = array_filter(
            [...$entry->requires, ...$entry->optionalRequires],
            fn (string $class) => isset($names[$class]),
        );

        return array_values(array_map(fn (string $class) => $names[$class], $required));
    }

    // ----------[ Tests ]----------

    /**
     * Tests point the way the code does: a test of the tests folder names no domain, and a domain's test, kept in its own
     * tests folder, names only its own domain and the domains it requires. The architecture suite and its fixtures read
     * the whole project, so they stay out of the scan.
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
                return [new FixtureCase('a core test naming a domain and a domain test naming an unrequired one are found', ['tests/Fixtures/TestsBoundary'], ['domain/TestOwner/tests/Commands/CrossDomainRecordTest.php:10 names the UnrequiredOwner domain, which TestOwner does not require', 'domain/TestOwner/tests/Commands/CrossDomainRecordTest.php:19 names the UnrequiredOwner domain, which TestOwner does not require', 'tests/Commands/CoreRecordTest.php:17 names the TestOwner domain outside its tests folder', 'tests/Commands/CoreRecordTest.php:7 names the TestOwner domain outside its tests folder'], judge: new TestsBoundaryValidator(base_path('tests/Fixtures/TestsBoundary'), ['TestOwner' => ['RequiredOwner'], 'RequiredOwner' => [], 'UnrequiredOwner' => []]))];
            }

            private const string FIXTURE = 'tests/Fixtures/TestsBoundary';

            #[TimeLimit(seconds: 10, reason: 'It reads the test references of every installed domain from the one walk.')]
            public function test_no_test_points_into_a_domain_it_does_not_belong_to_or_require(): void
            {
                $faults = ArchitectureTester::findingsOf(TestsBoundaryValidator::class);

                $message = ArchitectureTester::messageOf(TestsBoundaryValidator::class);

                $this->assertNoResults($faults, $message."\n".implode("\n", $faults));
            }

            public function test_a_core_test_naming_a_domain_and_a_domain_test_naming_an_unrequired_one_are_found(): void
            {
                $root = base_path(self::FIXTURE);
                $requirements = ['TestOwner' => ['RequiredOwner'], 'RequiredOwner' => [], 'UnrequiredOwner' => []];
                $validator = new TestsBoundaryValidator($root, $requirements);
                $faults = $validator->validate(ArchitectureTester::findingsByFile($validator, [$root]));

                $locations = array_map(fn (string $fault) => strtok($fault, ' '), $faults);

                $this->assertSame([
                    'domain/TestOwner/tests/Commands/CrossDomainRecordTest.php:10',
                    'domain/TestOwner/tests/Commands/CrossDomainRecordTest.php:19',
                    'tests/Commands/CoreRecordTest.php:17',
                    'tests/Commands/CoreRecordTest.php:7',
                ], $locations);
            }
        };
    }
}
