<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Validators\ScopeIndexValidator;

/**
 * The index suggester: a query whose scopes no index serves gets the index it wants, equality columns first and the
 * order column last, and a query an index serves, or one only a foreign key covers, is told apart.
 */
final class ScopeIndexesTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/ScopeIndexes';

    public function test_a_query_no_index_serves_gets_its_index_and_a_served_one_is_left_out(): void
    {
        $facts = self::validatorFindings(ScopeIndexValidator::class, [self::FIXTURE]);

        $expected = self::FIXTURE.'/PackageQueue.php:19'."\t".'packages: index (carrier_id, delivered_at, created_at) '
            .'for Package::query()->ofCarrier()->undelivered()->newestFirst()->get()';
        $this->assertSame([$expected], ScopeIndexValidator::faultsOf($facts));
    }
}
