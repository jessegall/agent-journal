<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\DataExits;

/**
 * A Spatie value class extends the base its values need: a Resource stands for a model and crosses the process edge,
 * a Data crosses it otherwise, and a Dto never crosses it.
 */
final class DataExitsTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/DataExits';

    public function test_a_crossing_dto_an_internal_data_a_model_data_and_a_dto_named_data_are_named_and_the_right_bases_pass(): void
    {
        $this->assertSame([
            'Tests\\Fixtures\\DataExits\\Data\\CartLine: Dto -> Data',
            'Tests\\Fixtures\\DataExits\\Data\\OrderRow: Data -> Resource',
            'Tests\\Fixtures\\DataExits\\Data\\OrderTotals: Data -> Dto',
            'Tests\\Fixtures\\DataExits\\Data\\Receipt: Dto -> Data',
            'Tests\\Fixtures\\DataExits\\Data\\SummaryData: named Data -> Tests\\Fixtures\\DataExits\\Data\\Summary',
        ], DataExits::misbasedIn([base_path(self::FIXTURE)]));
    }
}
