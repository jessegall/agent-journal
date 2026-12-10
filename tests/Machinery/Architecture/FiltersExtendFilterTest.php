<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\FilterContractValidator;
use Tests\Fixtures\FiltersExtendFilter\DemoOwnerFilter;
use Tests\Architecture\TestCase;

/**
 * Every class or enum named a filter implements the one Filter contract.
 */
final class FiltersExtendFilterTest extends TestCase
{
    public function test_a_filter_outside_the_contract_is_found(): void
    {
        $findings = self::validatorFindings(FilterContractValidator::class, ['tests/Fixtures/FiltersExtendFilter']);

        $this->assertSame([DemoOwnerFilter::class], self::classesOf($findings));
    }

    public function test_every_filter_implements_the_filter_contract(): void
    {
        $actual = ArchitectureTester::findingsOf(FilterContractValidator::class);

        $this->assertSame(
            [],
            $actual,
        );
    }

    /**
     * The class each fault names, in order.
     *
     * @param  array<string, list<mixed>>  $findings
     * @return list<string>
     */
    private static function classesOf(array $findings): array
    {
        $faults = array_merge([], ...array_values($findings));
        $classes = array_map(fn (string $fault) => explode(' ', explode("\t", $fault)[1])[0], $faults);
        sort($classes);

        return $classes;
    }
}
