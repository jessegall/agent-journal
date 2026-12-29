<?php

declare(strict_types=1);

namespace Tests\Support\QueryPlans;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Checks the plans the guard makes in the transaction of a test, with the queries given to it by hand so the guard's
 * own reports are not part of the test.
 */
#[TestSubject(QueryPlanGuard::class)]
final class QueryPlanGuardTest extends EngineTestCase
{
    private const string CALLER = 'app/Engine/TrialReader.php';

    public function test_a_read_of_a_growing_table_with_no_index_is_reported(): void
    {
        $guard = new QueryPlanGuard();

        $guard->check($this->queryOf('select * from "tasks" where "complexity" = ?', ['3']), self::CALLER);

        $this->assertCount(1, $guard->failures());
        $this->assertStringContainsString('tasks is read row by row', $guard->failures()[0]);
        $this->assertStringContainsString('complexity', $guard->failures()[0]);
        $this->assertStringContainsString('select * from "tasks"', $guard->failures()[0]);
        $this->assertStringContainsString("#[ReadsWholeTable('why', ['tasks'])]", $guard->failures()[0]);
    }

    public function test_a_read_through_the_index_of_its_condition_is_not_reported(): void
    {
        $guard = new QueryPlanGuard();

        $guard->check($this->queryOf('select * from "tasks" where "project_id" = ?', ['01K0000000000000000000000T']), self::CALLER);

        $this->assertSame([], $guard->failures());
    }

    public function test_a_read_of_a_small_table_is_not_reported(): void
    {
        $guard = new QueryPlanGuard();

        $guard->check($this->queryOf('select * from "projects" where "name" = ?', ['Journal']), self::CALLER);

        $this->assertSame([], $guard->failures());
    }

    public function test_a_walk_through_an_index_that_leaves_rows_out_is_reported_and_a_first_page_is_not(): void
    {
        $guard = new QueryPlanGuard();

        $guard->check($this->queryOf('select * from "tasks" order by "number" desc limit 20', []), self::CALLER);

        $this->assertSame([], $guard->failures());

        $guard->check($this->queryOf('select * from "tasks" where "complexity" = ? order by "number" desc limit 1', ['3']), self::CALLER);

        $this->assertCount(1, $guard->failures());
    }

    public function test_an_index_on_an_id_of_another_type_does_not_count(): void
    {
        $guard = new QueryPlanGuard();
        $newest = 'select max("updated_at") from "driver_runs" where "agents"."actor_id" = "driver_runs"."actor_id"';
        $textType = str_replace('"agents"."actor_id"', '"agents"."actor_id"::bpchar', $newest);

        $guard->check($this->queryOf("select ({$newest}) from \"agents\" where \"id\" = ?", ['01K0000000000000000000000T']), self::CALLER);

        $this->assertSame([], $guard->failures());

        $asBefore = str_replace('"driver_runs"."actor_id"', '"driver_runs"."actor_id"::text', $textType);

        $guard->check($this->queryOf("select ({$asBefore}) from \"agents\" where \"id\" = ?", ['01K0000000000000000000000T']), self::CALLER);

        $this->assertCount(1, $guard->failures());
    }

    public function test_the_test_sees_nothing_of_the_check(): void
    {
        $guard = new QueryPlanGuard();

        $before = DB::scalar("select reltuples from pg_class where relname = 'tasks'");

        $guard->check($this->queryOf('select * from "tasks" where "complexity" = ?', ['3']), self::CALLER);

        $this->assertSame('on', DB::scalar('show enable_seqscan'));
        $this->assertSame($before, DB::scalar("select reltuples from pg_class where relname = 'tasks'"));
    }

    public function test_new_query_shapes_are_checked_while_the_test_changes_the_table(): void
    {
        DB::statement('alter table tasks add column plan_guard_test integer');

        $first = new QueryPlanGuard();
        $first->check($this->queryOf('select * from tasks where abs(complexity) = ?', [3]), self::CALLER);
        $this->assertCount(1, $first->failures());

        $second = new QueryPlanGuard();
        $second->check($this->queryOf('select * from tasks where mod(complexity, 2) = ?', [1]), self::CALLER);
        $this->assertCount(1, $second->failures());
    }

    /**
     * The query as the database ran it, with the values it was given.
     *
     * @param  list<mixed>  $bindings
     */
    private function queryOf(string $sql, array $bindings): QueryExecuted
    {
        return new QueryExecuted($sql, $bindings, 0.0, DB::connection());
    }
}
