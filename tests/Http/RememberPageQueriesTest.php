<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Middleware\RememberPageQueries;
use Closure;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RememberPageQueries::class)]
final class RememberPageQueriesTest extends EngineTestCase
{
    public function test_a_page_sends_no_query_twice(): void
    {
        $this->actor();

        $this->get('/tasks')->assertOk();

        $queries = $this->queriesOf(fn () => $this->get('/tasks')->assertOk());

        $this->assertNotEmpty($queries);
        $this->assertSame([], array_values(array_diff_key($queries, array_unique($queries))));
    }

    /**
     * Each query the work sends, with its values.
     *
     * @param  Closure(): mixed  $work
     * @return list<string>
     */
    private function queriesOf(Closure $work): array
    {
        $queries = [];

        DB::listen(static function (QueryExecuted $query) use (&$queries): void {
            $queries[] = $query->toRawSql();
        });

        $work();

        return $queries;
    }
}
