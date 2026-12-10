<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use Tests\Architecture\Support\MappedCollectionRule;
use Tests\Architecture\TestCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * A Data, Dto or Resource is handed the raw items of a #[DataCollectionOf] property and hydrates them itself, through
 * the item's own fromX() factory that Spatie calls by name; a list mapped item by item before it is built is listed.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the project.')]
final class MappedCollectionsTest extends TestCase
{
    public function test_a_list_mapped_by_hand_into_a_collection_is_listed_and_raw_items_pass(): void
    {
        $this->assertSame(
            ['tests/Deprecated/Fixtures/MappedCollections/Bookcase.php:31', 'tests/Deprecated/Fixtures/MappedCollections/Bookcase.php:39'],
            MappedCollectionRule::in([base_path('tests/Deprecated/Fixtures/MappedCollections')]),
        );
    }

    public function test_no_value_of_the_project_is_handed_a_collection_mapped_by_hand(): void
    {
        $this->assertNoResults(MappedCollectionRule::in([app_path(), ...DomainFileReader::domainCode()]));
    }
}
