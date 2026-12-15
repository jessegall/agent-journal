<?php

declare(strict_types=1);

namespace Tests\Engine\AffectedTests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\AffectedTests\AffectedTestPicker;
use Tests\Support\AffectedTests\AffectedTestSelection;
use Tests\Support\AffectedTests\ConfigChange;
use Tests\Support\AffectedTests\RankedTest;

/**
 * Checks which tests the affected-test selection picks for a change in a small code tree; it runs none of them.
 *
 * @internal
 */
final class AffectedTestPickerTest extends TestCase
{
    /**
     * The code tree the selection reads.
     */
    private const string TREE = __DIR__.'/../../Fixtures/AffectedTests/tree';

    /**
     * The changes and the test files each one must pick, no more and no fewer.
     *
     * @return array<string, array{list<string>, list<string>}>
     */
    public static function changes(): array
    {
        return [
            'a class reaches its tests and the tests of its users, three rings out' => [
                [
                    'app/Services/PriceCalculator.php',
                ],
                [
                    'tests/Feature/InvoiceControllerTest.php',
                    'tests/Unit/InvoiceServiceTest.php',
                    'tests/Unit/PriceCalculatorTest.php',
                ],
            ],
            'a changed config value reaches the tests of the code reading it' => [
                [
                    AffectedTestPicker::CONFIG.'billing.tax.rate',
                ],
                [
                    'tests/Unit/TaxRateTest.php',
                ],
            ],
            'a changed config key reaches the code reading a key inside it' => [
                [
                    AffectedTestPicker::CONFIG.'billing.tax',
                ],
                [
                    'tests/Unit/TaxRateTest.php',
                ],
            ],
            'a config key read through the attribute reaches its tests' => [
                [
                    AffectedTestPicker::CONFIG.'mail.from',
                ],
                [
                    'tests/Unit/ReceiptSenderTest.php',
                ],
            ],
            'a config key nothing reads picks nothing' => [
                [
                    AffectedTestPicker::CONFIG.'billing.currency',
                ],
                [],
            ],
            'an implementation reaches the tests of the interface it is bound to' => [
                [
                    'app/Services/SmtpMailer.php',
                ],
                [
                    'tests/Unit/MailerTest.php',
                ],
            ],
            'a listener reaches the tests of the event it handles' => [
                [
                    'app/Listeners/SendReceipt.php',
                ],
                [
                    'tests/Unit/InvoicePaidTest.php',
                ],
            ],
            'a route file reaches the tests that ask for its route names' => [
                [
                    'routes/web.php',
                ],
                [
                    'tests/Feature/InvoiceRoutesTest.php',
                ],
            ],
            'a migration reaches the tests of the model of its table' => [
                [
                    'database/migrations/2026_01_01_000000_create_invoices_table.php',
                ],
                [
                    'tests/Unit/InvoiceModelTest.php',
                ],
            ],
            'a changed test picks itself' => [
                [
                    'tests/Unit/MailerTest.php',
                ],
                [
                    'tests/Unit/MailerTest.php',
                ],
            ],
            'a file outside the code picks nothing' => [
                [
                    'README.md',
                ],
                [],
            ],
        ];
    }

    /**
     * A change picks exactly the tests it can break.
     *
     * @param  list<string>  $changed
     * @param  list<string>  $expected
     */
    #[DataProvider('changes')]
    public function test_a_change_picks_the_tests_it_can_break(array $changed, array $expected): void
    {
        $selection = new AffectedTestPicker(self::TREE)->for($changed);

        self::assertSame($expected, $selection->files());
    }

    /**
     * A change to a file every test depends on never requests the full suite: the change runs what its code reaches.
     */
    public function test_a_global_file_never_requests_the_full_suite(): void
    {
        $picker = new AffectedTestPicker(self::TREE);
        $selection = $picker->for(['app/Services/PriceCalculator.php', 'config/app.php', 'composer.lock']);

        self::assertSame($picker->for(['app/Services/PriceCalculator.php'])->files(), $selection->files());
    }

    /**
     * A package whose locked version changed reaches the tests of the code that uses its namespaces.
     */
    public function test_a_changed_package_reaches_the_tests_of_the_code_using_it(): void
    {
        $picker = new AffectedTestPicker(self::TREE);
        $selection = $picker->for([AffectedTestPicker::PACKAGE.'acme/mailkit']);

        self::assertNotSame([], $selection->files());
        self::assertSame($picker->for(['app/Services/SmtpMailer.php'])->files(), $selection->files());
    }

    /**
     * The tests picked are named down to their methods, so a run takes exactly those.
     */
    public function test_the_picked_tests_carry_their_class_and_methods(): void
    {
        $selection = new AffectedTestPicker(self::TREE)->for(['app/Services/PriceCalculator.php']);
        $byFile = [];

        foreach ($selection->tests as $test) {
            $byFile[$test->file] = [
                $test->class,
                $test->methods,
                $test->step,
            ];
        }

        self::assertSame([
            'Tests\Unit\PriceCalculatorTest',
            [
                'test_total',
            ],
            1,
        ], $byFile['tests/Unit/PriceCalculatorTest.php']);
        self::assertSame([
            'Tests\Feature\InvoiceControllerTest',
            [
                'test_index',
            ],
            3,
        ], $byFile['tests/Feature/InvoiceControllerTest.php']);
    }

    /**
     * A failed test's class is found with all its test methods, so the next run takes the whole class.
     */
    public function test_the_test_methods_of_a_class_are_found(): void
    {
        $methods = new AffectedTestPicker(self::TREE)->testMethodsOf([
            'Tests\Unit\PriceCalculatorTest',
            'Tests\Unit\GoneTest',
        ]);

        self::assertSame(['Tests\Unit\PriceCalculatorTest' => ['test_total']], $methods);
    }

    /**
     * The trail leads from the changed file, ring by ring, to each test the run takes.
     */
    public function test_the_trail_leads_from_the_change_to_each_picked_test(): void
    {
        $selection = new AffectedTestPicker(self::TREE)->for(['app/Services/PriceCalculator.php']);
        $from = [];

        foreach ($selection->trailToTests() as $step) {
            $from[$step->file] = [
                $step->step,
                $step->from,
            ];
        }

        self::assertSame([0, []], $from['app/Services/PriceCalculator.php']);
        self::assertSame([1, ['app/Services/PriceCalculator.php']], $from['app/Services/InvoiceService.php']);
        self::assertSame([2, ['app/Services/InvoiceService.php']], $from['app/Http/InvoiceController.php']);
        self::assertSame([3, ['app/Http/InvoiceController.php']], $from['tests/Feature/InvoiceControllerTest.php']);
    }

    /**
     * A filter that outgrows the length PCRE compiles falls back to whole classes, and a compiled one still matches them.
     */
    public function test_a_long_filter_is_cut_to_whole_classes_that_compile(): void
    {
        $class = 'Tests\\Concepts\\Payroll\\WorkerPayrollTest';
        $methods = array_map(fn (int $i): string => 'test_a_long_method_name_number_'.$i, range(1, 600));
        $selection = AffectedTestSelection::nearestOf([new RankedTest('tests/Concepts/Payroll/WorkerPayrollTest.php', $class, $methods, 0, 0)], 600, 0);
        $filter = $selection->filter();

        self::assertStringContainsString('WorkerPayrollTest::(test_a_long', $selection->filter(100000));
        self::assertSame('('.preg_quote($class, '~').'::)', $filter);
        self::assertSame(1, preg_match('/'.$filter.'/i', $class.'::test_a_long_method_name_number_7'));
    }

    /**
     * The keys whose value changed between two versions of a config file are found, nested ones in full and a list as
     * one value.
     */
    public function test_the_changed_keys_of_a_config_file_are_found(): void
    {
        $before = [
            'tax' => [
                'rate' => 21,
                'name' => 'VAT',
            ],
            'currencies' => [
                'EUR',
            ],
            'gone' => true,
        ];
        $after = [
            'tax' => [
                'rate' => 9,
                'name' => 'VAT',
            ],
            'currencies' => [
                'EUR',
                'USD',
            ],
            'new' => 1,
        ];

        $keys = ConfigChange::keysBetween('billing', $before, $after);

        sort($keys);

        self::assertSame(['billing.currencies', 'billing.gone', 'billing.new', 'billing.tax.rate'], $keys);
    }
}
