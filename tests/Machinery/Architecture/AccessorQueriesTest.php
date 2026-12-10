<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Validators\AccessorReadValidator;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A model's Attribute accessor is read by its snake case name, as the generated @property block names it, never by its
 * camel case method name, though Laravel resolves both.
 * AccessorReadValidator lists every other.
 */
#[TimeLimit(seconds: 60, reason: 'It parses every PHP file of app and domain.')]
final class AccessorQueriesTest extends TestCase
{
    private const string HOW_TO_FIX = 'Read each accessor by its snake case name: ';

    private const string FIXTURE = 'tests/Fixtures/AccessorReads';

    public function test_no_accessor_is_read_by_its_camel_case_name(): void
    {
        $output = $this->validateOutput('app', 'domain');

        $this->assertNoResults(trim($output), self::HOW_TO_FIX.$output);
    }

    public function test_camel_case_reads_are_listed_and_snake_case_reads_are_not(): void
    {
        preg_match_all('#AccessorReads/(\w+)\.php:(\d+)\t#', $this->validateOutput(self::FIXTURE), $found, PREG_SET_ORDER);

        $actual = array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found);
        $this->assertSame(
            ['Package:20', 'PackageService:15'],
            $actual,
        );
    }

    private function validateOutput(string ...$paths): string
    {
        $facts = self::validatorFindings(AccessorReadValidator::class, array_values($paths));

        return implode("\n", AccessorReadValidator::faultsOf($facts));
    }
}
