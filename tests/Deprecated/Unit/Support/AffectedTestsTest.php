<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Support;

use Tests\Deprecated\Support\AffectedTestPicker;
use Tests\Deprecated\Support\AffectedTestSelection;
use Tests\Deprecated\TestCase;

/**
 * Picking the tests a change can break from the code's syntax trees, on a small tree of classes and tests.
 */
final class AffectedTestsTest extends TestCase
{
    private const string TREE = 'tests/Deprecated/Fixtures/AffectedTests';

    public function test_the_tests_are_ranked_by_step_and_then_by_how_many_of_the_steps_classes_they_name(): void
    {
        $selection = $this->affectedBy('app/Widget.php');

        $this->assertSame(
            ['tests/WidgetShapeTest.php', 'tests/ShapeDrawerTest.php', 'tests/WidgetTest.php', 'tests/WidgetBoxTest.php'],
            $selection->testFiles(),
        );
        $this->assertSame(0, $selection->leftOut);
    }

    public function test_a_bound_class_reaches_the_tests_of_its_binding_and_a_listener_those_of_its_event(): void
    {
        $this->assertSame(['tests/PrinterTest.php'], $this->affectedBy('app/InkPrinter.php')->testFiles());
        $this->assertSame(['tests/PaperJamTest.php'], $this->affectedBy('app/ClearJam.php')->testFiles());
    }

    public function test_a_changed_test_file_runs_itself(): void
    {
        $this->assertSame(['tests/WidgetBoxTest.php'], $this->affectedBy('tests/WidgetBoxTest.php')->testFiles());
    }

    public function test_past_the_most_test_methods_a_file_is_cut_by_method_and_the_rest_is_left_out(): void
    {
        $selection = $this->affectedBy('app/Crowded.php');

        $expected = range(1, 100);
        $actual = array_map(
            fn (string $method) => (int) substr($method, strlen('test_')),
            $selection->testsByFile['tests/CrowdedTest.php']['methods'],
        );
        $this->assertSame($expected, $actual);
        $this->assertSame(1, $selection->leftOut);
        $this->assertMatchesRegularExpression($selection->filter(), 'Fixture\Tests\CrowdedTest::test_100');
        $this->assertDoesNotMatchRegularExpression($selection->filter(), 'Fixture\Tests\CrowdedTest::test_101');
    }

    public function test_a_change_no_class_names_reaches_no_test_but_the_architecture_tests(): void
    {
        $unreached = $this->affectedBy('config/journal.php');

        $this->assertSame([], $unreached->testsByFile);
        $this->assertSame(['tests/Architecture/LayersTest.php'], $unreached->runFiles());
    }

    public function test_an_affected_run_takes_the_architecture_tests_whole_outside_its_count(): void
    {
        $crowded = $this->affectedBy('app/Crowded.php');

        $this->assertSame(100, $crowded->methodCount());
        $this->assertSame(['tests/CrowdedTest.php', 'tests/Architecture/LayersTest.php'], $crowded->runFiles());
        $this->assertMatchesRegularExpression($crowded->filter(), 'Fixture\Tests\Architecture\LayersTest::test_names');
    }

    public function test_the_filter_of_a_wide_selection_still_compiles_and_names_only_what_it_takes(): void
    {
        $methods = array_map(fn (int $number) => "test_a_long_descriptive_test_method_name_number_{$number}", range(1, 100));
        $architecture = [];

        foreach (range(1, 400) as $number) {
            $architecture["tests/Architecture/Rule{$number}Test.php"] = [
                'class' => "Tests\\Architecture\\Rule{$number}Test",
                'methods' => array_map(fn (int $method) => "test_rule_{$number}_holds_in_case_{$method}", range(1, 3)),
            ];
        }

        $selection = new AffectedTestSelection(
            ['tests/WideTest.php' => ['class' => 'Tests\\WideTest', 'methods' => $methods]],
            0,
            0,
            $architecture,
        );

        $this->assertMatchesRegularExpression($selection->filter(), 'Tests\\WideTest::test_a_long_descriptive_test_method_name_number_100');
        $dataSet = "Tests\\WideTest::{$methods[6]} with data set #0";
        $this->assertMatchesRegularExpression($selection->filter(), $dataSet);
        $this->assertMatchesRegularExpression($selection->filter(), 'Tests\\Architecture\\Rule400Test::test_rule_400_holds_in_case_3');
        $this->assertDoesNotMatchRegularExpression($selection->filter(), 'Tests\\WideTest::test_another_method');
    }

    private function affectedBy(string $file): AffectedTestSelection
    {
        return new AffectedTestPicker(base_path(self::TREE))->for([$file]);
    }
}
