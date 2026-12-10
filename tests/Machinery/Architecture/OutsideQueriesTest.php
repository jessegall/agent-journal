<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Validators\OutsideQueryValidator;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Outside its own model, a query chains only the model's scopes and then a read, so every way a model is filtered or
 * ordered is named on the model. OutsideQueryValidator lists every other.
 */
final class OutsideQueriesTest extends TestCase
{
    private const string HOW_TO_FIX = 'Filter and order each through a scope of its model: ';

    private const string FIXTURE = 'tests/Fixtures/OutsideQueries';

    #[TimeLimit(seconds: 20, reason: 'A cold scan cache parses every PHP file of app and domain.')]
    public function test_no_query_filters_or_orders_outside_its_model(): void
    {
        $output = $this->validateOutput('app', 'domain');

        $this->assertNoResults(trim($output), self::HOW_TO_FIX.$output);
    }

    public function test_a_raw_filter_or_order_from_outside_is_listed_and_scopes_key_reads_and_the_models_are_not(): void
    {
        preg_match_all('/\tquery of \S+ calls (\w+)/', $this->validateOutput(self::FIXTURE), $listed);

        $this->assertSame(['where', 'orderBy'], $listed[1]);
    }

    private function validateOutput(string ...$paths): string
    {
        $facts = self::validatorFindings(OutsideQueryValidator::class, array_values($paths));

        return implode("\n", OutsideQueryValidator::faultsOf($facts));
    }
}
