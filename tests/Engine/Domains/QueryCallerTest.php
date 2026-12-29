<?php

declare(strict_types=1);

namespace Tests\Engine\Domains;

use App\Engine\Domains\QueryCaller;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Checks which code a query is attributed to.
 */
#[TestSubject(QueryCaller::class)]
final class QueryCallerTest extends EngineTestCase
{
    public function test_code_that_only_runs_the_work_of_a_test_for_somebody_is_no_sender(): void
    {
        $place = $this->current()->actingAsJournal(QueryCaller::place(...));

        $this->assertTrue($place->isEmpty());
    }
}
