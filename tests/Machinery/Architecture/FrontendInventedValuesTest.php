<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\FrontendInventedValueValidator;
use Tests\Architecture\TestCase;

final class FrontendInventedValuesTest extends TestCase
{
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
