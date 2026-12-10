<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\PageDataResolverNameScan;
use Tests\Fixtures\PageDataResolverNames\ProjectsResolver;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every page data resolver is named for the data it gives: a class that extends PageDataResolver ends in DataResolver,
 * such as ProjectsDataResolver.
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
final class PageDataResolverNamesTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/PageDataResolverNames';

    private const string FIX = 'Put these lines in a file and rename them with php tools/refactor move-classes --list=<file> --apply:';

    public function test_a_page_data_resolver_named_without_data_is_found_and_one_named_for_data_is_not(): void
    {
        $this->assertSame([ProjectsResolver::class], self::findingsIn([base_path(self::FIXTURES)]));
    }

    public function test_a_misnamed_resolver_is_renamed_with_data_before_resolver(): void
    {
        $this->assertSame('App\\Http\\ProjectsDataResolver', PageDataResolverNameScan::dataNameOf('App\\Http\\ProjectsResolver'));
    }

    public function test_every_page_data_resolver_is_named_for_data(): void
    {
        $found = self::findingsIn([app_path(), ...DomainFileReader::domainCode()]);
        $moves = array_map(self::moveOf(...), $found);

        $this->assertNoResults($moves, self::FIX);
    }

    /**
     * The move line that renames the class for its data.
     */
    private static function moveOf(string $class): string
    {
        $renamed = PageDataResolverNameScan::dataNameOf($class);

        return "{$class} {$renamed}";
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function findingsIn(array $folders): array
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(PageDataResolverNameScan::class, $folders) as $findings) {
            array_push($found, ...$findings);
        }

        sort($found);

        return $found;
    }
}
