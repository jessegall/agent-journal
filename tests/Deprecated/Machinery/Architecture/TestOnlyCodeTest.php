<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use Tests\Architecture\Support\DeadCode;
use Tests\Architecture\TestCase;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

final class TestOnlyCodeTest extends TestCase
{
    private const string FIXTURE = 'tests/Deprecated/Fixtures/DeadCode';

    #[TimeLimit(seconds: 45, reason: 'It reads PHP declarations and reaches them from production sources.')]
    public function test_code_used_only_by_tests_is_removed(): void
    {
        $this->assertNoResults(DeadCode::of(base_path())['testOnly']);
    }

    public function test_the_scan_reports_a_class_method_and_function_used_only_by_tests(): void
    {
        $findings = $this->fixtureSymbols();

        $this->assertSame(['App\\OnlyTested', 'App\\Supported::testedMethod', 'testedFunction'], $findings);
    }

    /** @return list<string> */
    private function fixtureSymbols(): array
    {
        $findings = DeadCode::of(base_path(self::FIXTURE))['testOnly'];

        $symbols = array_map(fn (string $finding) => substr($finding, strpos($finding, ':') + 1), $findings);
        $symbols = array_map(fn (string $symbol) => ltrim($symbol, '0123456789:'), $symbols);
        sort($symbols);

        return $symbols;
    }
}
