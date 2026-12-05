<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\DataExits;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A Spatie value class extends the base its values need: a Resource stands for a model and only goes out,
 * a Data goes out otherwise or is stored, and a Dto never leaves the server and is never named Data.
 */
#[TimeLimit(seconds: 30, reason: 'It parses every PHP file of app and the domains.')]
final class DataExitsTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/DataExits';

    private const string FIX = 'Switch, rename and move them with php tools/refactoring/data-bases.php --apply';

    public function test_a_crossing_dto_an_internal_data_a_model_data_and_a_dto_named_data_are_named_and_the_right_bases_pass(): void
    {
        $this->assertSame([
            'Tests\\Fixtures\\DataExits\\Data\\BookcaseLine: Dto -> Data',
            'Tests\\Fixtures\\DataExits\\Data\\CartLine: Dto -> Data',
            'Tests\\Fixtures\\DataExits\\Data\\OrderRow: Data -> Resource',
            'Tests\\Fixtures\\DataExits\\Data\\OrderSubmission: Dto -> Data',
            'Tests\\Fixtures\\DataExits\\Data\\OrderTotals: Data -> Dto',
            'Tests\\Fixtures\\DataExits\\Data\\Receipt: Dto -> Data',
            'Tests\\Fixtures\\DataExits\\Data\\ReceiptLine: Dto -> Data',
            'Tests\\Fixtures\\DataExits\\Data\\RefundRow: Dto -> Resource',
            'Tests\\Fixtures\\DataExits\\Data\\ReturnNote: Dto -> Data',
            'Tests\\Fixtures\\DataExits\\Data\\ShipmentReceipt: Dto -> Data',
            'Tests\\Fixtures\\DataExits\\Data\\SummaryData: named Data -> Tests\\Fixtures\\DataExits\\Data\\Summary',
        ], DataExits::wrongBaseIn([base_path(self::FIXTURE)]));
    }

    public function test_every_value_class_of_the_project_extends_the_base_its_values_need(): void
    {
        $folders = [base_path('app'), ...glob(base_path('domain/*/src'), GLOB_ONLYDIR) ?: []];

        $this->assertNoResults(DataExits::wrongBaseIn($folders), self::FIX);
    }
}
