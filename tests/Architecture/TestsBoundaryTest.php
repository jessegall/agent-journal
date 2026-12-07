<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Domains\DomainEntry;
use App\Domains\DomainRegistry;
use Tests\Architecture\Support\NamesUsedAnywhere;
use Tests\Architecture\Support\NameUse;
use Tests\Architecture\Support\ProjectRootList;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Tests point the way the code does: a test of the tests folder names no domain, and a domain's test, kept in its own
 * tests folder, names only its own domain and the domains it requires. The architecture suite and its fixtures read
 * the whole project, so they stay out of the scan.
 */
final class TestsBoundaryTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/TestsBoundary';

    private const string DOMAIN_NAME = '/^\\\\?Domain\\\\([A-Z][A-Za-z0-9]*)\\\\/';

    private const string DOMAIN_TEST_PATH = '#^domain/([A-Z][A-Za-z0-9]*)/tests/#';

    private const string HOW_TO_FIX = 'Move each test into the tests folder of the domain it tests, or name only what '
        .'its own domain requires: ';

    #[TimeLimit(seconds: 10, reason: 'It scans test references in every installed domain.')]
    public function test_no_test_points_into_a_domain_it_does_not_belong_to_or_require(): void
    {
        $registry = $this->app->make(DomainRegistry::class);
        $core = array_values(array_filter(
            DomainFileReader::in([base_path('tests')]),
            fn (string $file) => ! str_starts_with($file, base_path('tests/Architecture/'))
                && ! str_starts_with($file, base_path('tests/Fixtures/')),
        ));
        $domains = DomainFileReader::in(glob(base_path('domain/*/tests'), GLOB_ONLYDIR) ?: []);
        $faults = $this->faultsOf([...$core, ...$domains], base_path(), $this->requirementsOf($registry->all()));

        $this->assertNoResults($faults, self::HOW_TO_FIX.implode("\n", $faults));
    }

    public function test_a_core_test_naming_a_domain_and_a_domain_test_naming_an_unrequired_one_are_found(): void
    {
        $root = base_path(self::FIXTURE);
        $faults = $this->faultsOf(DomainFileReader::in([$root]), $root, ['TestOwner' => ['RequiredOwner'], 'RequiredOwner' => [], 'UnrequiredOwner' => []]);

        $locations = array_map(fn (string $fault) => strtok($fault, ' '), $faults);

        $this->assertSame([
            'domain/TestOwner/tests/Commands/CrossDomainRecordTest.php:10',
            'domain/TestOwner/tests/Commands/CrossDomainRecordTest.php:19',
            'tests/Commands/CoreRecordTest.php:17',
            'tests/Commands/CoreRecordTest.php:7',
        ], $locations);
    }

    /**
     * @param  list<string>  $files
     * @param  array<string, list<string>>  $requirements  each installed domain's name with the names it requires; a
     *                                                     namespace under Domain that no installed domain owns is none
     * @return list<string>
     */
    private function faultsOf(array $files, string $root, array $requirements): array
    {
        $faults = [];
        $uses = NamesUsedAnywhere::usesIn($files, ProjectRootList::fromComposer(base_path('composer.json')));

        foreach ($uses as $use) {
            $fault = $this->faultOf($use, $root, $requirements);

            if ($fault !== null) {
                $faults[$fault] = true;
            }
        }

        $found = array_keys($faults);
        sort($found);

        return $found;
    }

    /**
     * @param  array<string, list<string>>  $requirements
     */
    private function faultOf(NameUse $use, string $root, array $requirements): string|null
    {
        if (preg_match(self::DOMAIN_NAME, $use->name, $named) !== 1) {
            return null;
        }

        $path = substr($use->file, strlen($root) + 1);
        $owner = $named[1];

        if (! array_key_exists($owner, $requirements)) {
            return null;
        }

        if (preg_match(self::DOMAIN_TEST_PATH, $path, $holder) !== 1) {
            return "{$path}:{$use->line} names the {$owner} domain outside its tests folder";
        }

        if ($owner === $holder[1] || in_array($owner, $requirements[$holder[1]], true)) {
            return null;
        }

        return "{$path}:{$use->line} names the {$owner} domain, which {$holder[1]} does not require";
    }

    /**
     * @param  list<DomainEntry>  $entries
     * @return array<string, list<string>>
     */
    private function requirementsOf(array $entries): array
    {
        $names = [];

        foreach ($entries as $entry) {
            $names[$entry->className()] = substr($entry->namespace, strlen('Domain\\'));
        }

        $requirements = [];

        foreach ($entries as $entry) {
            $requirements[$names[$entry->className()]] = array_values(array_map(
                fn (string $required) => $names[$required],
                array_filter(
                    [...$entry->requires, ...$entry->optionalRequires],
                    fn (string $required) => isset($names[$required]),
                ),
            ));
        }

        return $requirements;
    }
}
