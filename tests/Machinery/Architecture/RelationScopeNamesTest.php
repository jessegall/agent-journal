<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\RelationScopeNameScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * No model scope is named with<Relation> for one of the model's relationships: a scope that filters by
 * it is having<Relation>, and loading it is #[Load] or with().
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
final class RelationScopeNamesTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/RelationScopeNames';

    public function test_a_scope_named_for_a_relationship_is_found_and_one_named_for_a_column_is_not(): void
    {
        $this->assertSame(['Note::withLines'], self::findingsIn([base_path(self::FIXTURES)]));
    }

    public function test_no_model_scope_is_named_for_its_relationship(): void
    {
        $found = self::findingsIn([app_path(), ...DomainFileReader::domainCode()]);

        $this->assertNoResults($found, 'Name a filter having<Relation>, and load the relationship with #[Load] or with():');
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function findingsIn(array $folders): array
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(RelationScopeNameScan::class, $folders) as $findings) {
            array_push($found, ...$findings);
        }

        sort($found);

        return $found;
    }
}
