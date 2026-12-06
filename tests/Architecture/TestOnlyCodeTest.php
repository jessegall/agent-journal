<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\ToolFileScan;
use Tests\Support\TimeLimits\TimeLimit;

final class TestOnlyCodeTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/DeadCode';

    #[TimeLimit(seconds: 45, reason: 'It reads PHP declarations and reaches them from production sources.')]
    public function test_code_used_only_by_tests_is_removed(): void
    {
        ToolFileScan::load('dead-code.php');
        $this->assertNoResults(deadCodeOf(base_path())['testOnly']);
    }

    public function test_the_scan_reports_a_class_method_and_function_used_only_by_tests(): void
    {
        $findings = $this->fixtureSymbols();

        $this->assertSame(['App\\OnlyTested', 'App\\Supported::testedMethod', 'testedFunction'], $findings);
    }

    /** @return list<string> */
    private function fixtureSymbols(): array
    {
        ToolFileScan::load('dead-code.php');
        $findings = deadCodeOf(base_path(self::FIXTURE))['testOnly'];

        $symbols = array_map(fn (string $finding) => substr($finding, strpos($finding, ':') + 1), $findings);
        $symbols = array_map(fn (string $symbol) => ltrim($symbol, '0123456789:'), $symbols);
        sort($symbols);

        return $symbols;
    }
}
