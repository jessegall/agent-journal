<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\FrontendInventedValueValidator;
use Tests\Support\TimeLimits\TimeLimit;

final class FrontendInventedValuesTest extends TestCase
{
    #[TimeLimit(seconds: 20, reason: 'Reads TypeScript and Vue scripts across the Core and domain frontends.')]
    public function test_the_frontend_does_not_invent_server_values(): void
    {
        $this->assertNoResults(ArchitectureTester::findingsOf(FrontendInventedValueValidator::class));
    }

    public function test_empty_literals_constructed_values_and_casts_are_reported(): void
    {
        $fixture = 'tests/Fixtures/FrontendInventedValues/Facts.ts';
        $facts = ArchitectureTester::findingsByFile(FrontendInventedValueValidator::class, [base_path($fixture)]);
        $findings = str_replace(base_path().'/', '', self::faultLines($facts));

        $expected = array_map(fn (int $line) => "{$fixture}:{$line}", range(4, 10));
        $actual = array_map(fn (string $finding) => explode("\t", $finding, 2)[0], explode("\n", $findings));
        $this->assertSame(
            $expected,
            $actual,
        );
    }
}
