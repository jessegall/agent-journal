<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\DataExitRule;
use Tests\Architecture\Validators\DataExitValidator;
use Tests\Fixtures\DataExits\Data\BookcaseLine;
use Tests\Fixtures\DataExits\Data\CartLine;
use Tests\Fixtures\DataExits\Data\OrderRecord;
use Tests\Fixtures\DataExits\Data\OrderSubmission;
use Tests\Fixtures\DataExits\Data\OrderTotal;
use Tests\Fixtures\DataExits\Data\Receipt;
use Tests\Fixtures\DataExits\Data\ReceiptLine;
use Tests\Fixtures\DataExits\Data\RefundRecord;
use Tests\Fixtures\DataExits\Data\ReturnNote;
use Tests\Fixtures\DataExits\Data\ShipmentReceipt;
use Tests\Fixtures\DataExits\Data\SummaryData;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Tools\DataBases;
use Tests\Architecture\TestCase;

/**
 * A Spatie value class extends the base its values need: a Resource stands for a model and only goes out,
 * a Data goes out otherwise or is stored, and a Dto never leaves the server and is never named Data.
 */
#[TimeLimit(seconds: 30, reason: 'It parses every PHP file of app and the domains.')]
final class DataExitsTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/DataExits';

    public function test_a_crossing_dto_an_internal_data_a_model_data_and_a_dto_named_data_are_named_and_the_right_bases_pass(): void
    {
        $this->assertSame([
            DataExitRule::wrongBase(BookcaseLine::class, 'Dto', 'Data'),
            DataExitRule::wrongBase(CartLine::class, 'Dto', 'Data'),
            DataExitRule::wrongBase(OrderRecord::class, 'Data', 'Resource'),
            DataExitRule::wrongBase(OrderSubmission::class, 'Dto', 'Data'),
            DataExitRule::wrongBase(OrderTotal::class, 'Data', 'Dto'),
            DataExitRule::wrongBase(Receipt::class, 'Dto', 'Data'),
            DataExitRule::wrongBase(ReceiptLine::class, 'Dto', 'Data'),
            DataExitRule::wrongBase(RefundRecord::class, 'Dto', 'Resource'),
            DataExitRule::wrongBase(ReturnNote::class, 'Dto', 'Data'),
            DataExitRule::wrongBase(ShipmentReceipt::class, 'Dto', 'Data'),
            DataExitRule::namedData(SummaryData::class),
        ], self::fixtureFindings());
    }

    public function test_the_tool_leaves_the_fixture_with_nothing_to_find(): void
    {
        $found = self::findingsAfterTool(new DataBases(), DataExitValidator::class, [self::FIXTURE]);

        $this->assertSame([], $found);
    }

    public function test_every_value_class_of_the_project_extends_the_base_its_values_need(): void
    {
        $found = ArchitectureTester::findingsOf(DataExitValidator::class);

        $this->assertNoResults($found, ArchitectureTester::messageOf(DataExitValidator::class));
    }

    /**
     * What the rule finds in the fixture classes together.
     *
     * @return list<string>
     */
    private static function fixtureFindings(): array
    {
        $facts = ArchitectureTester::findingsByFile(DataExitValidator::class, [base_path(self::FIXTURE)]);

        return new DataExitValidator()->validate($facts);
    }
}
