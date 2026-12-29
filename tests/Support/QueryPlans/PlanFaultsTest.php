<?php

declare(strict_types=1);

namespace Tests\Support\QueryPlans;

use App\Engine\Domains\QueryPlans\Enums\PlanFaultType;
use App\Engine\Domains\QueryPlans\IndexFact;
use App\Engine\Domains\QueryPlans\PlanFault;
use App\Engine\Domains\QueryPlans\PlanFaults;
use App\Engine\Options\Some;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * A plan of EXPLAIN gives each node its type, its table or index and its filter or condition; these tests give the
 * plans a node can have and check which of them are faults.
 */
#[TestSubject(PlanFaults::class)]
final class PlanFaultsTest extends EngineTestCase
{
    public function test_a_sequential_read_of_a_table_is_a_fault(): void
    {
        $plan = ['Node Type' => 'Seq Scan', 'Relation Name' => 'driver_runs', 'Filter' => '(actor_id = $1)'];

        $faults = PlanFaults::of($plan, []);

        $this->assertCount(1, $faults);
        $this->assertSame('driver_runs', $faults[0]->table);
        $this->assertSame(PlanFaultType::Sequential, $faults[0]->type);
    }

    public function test_an_index_that_gives_the_rows_in_order_with_no_condition_is_a_fault(): void
    {
        $plan = ['Node Type' => 'Index Scan', 'Index Name' => 'runs_number_index', 'Filter' => '(event = $1)'];

        $faults = PlanFaults::of($plan, ['runs_number_index' => new IndexFact('driver_runs', false, firstColumn: new Some('driver_run_id'))]);

        $this->assertCount(1, $faults);
        $this->assertSame('driver_runs', $faults[0]->table);
        $this->assertSame(PlanFaultType::WithoutCondition, $faults[0]->type);
        $this->assertSame('(event = $1)', $faults[0]->detail->get());
    }

    public function test_an_index_joined_in_its_order_with_the_rows_a_recursive_query_found_is_not_a_fault(): void
    {
        $found = ['Node Type' => 'Sort', 'Plans' => [['Node Type' => 'WorkTable Scan', 'CTE Name' => 'family']]];

        $this->assertSame([], $this->faultsOfJoinWith($found, '(family.id = agents.parent_id)'));
    }

    public function test_such_a_join_on_another_column_than_the_first_of_the_index_is_a_fault(): void
    {
        $found = ['Node Type' => 'Sort', 'Plans' => [['Node Type' => 'WorkTable Scan', 'CTE Name' => 'family']]];

        $faults = $this->faultsOfJoinWith($found, '(family.id = agents.owner_actor_id)');

        $this->assertCount(1, $faults);
        $this->assertSame(PlanFaultType::WithoutCondition, $faults[0]->type);
    }

    public function test_an_index_joined_in_its_order_with_the_rows_of_another_table_is_a_fault(): void
    {
        $runs = [
            'Node Type' => 'Index Scan',
            'Index Name' => 'driver_runs_actor_id_index',
            'Index Cond' => '(actor_id = $1)',
        ];

        $faults = $this->faultsOfJoinWith($runs, '(driver_runs.agent_id = agents.parent_id)');

        $this->assertCount(1, $faults);
        $this->assertSame('agents', $faults[0]->table);
    }

    public function test_a_condition_on_the_first_column_of_the_index_is_not_a_fault(): void
    {
        $plan = [
            'Node Type' => 'Index Scan',
            'Index Name' => 'driver_runs_driver_run_id_number_index',
            'Index Cond' => '(driver_run_id = $1)',
        ];

        $indexes = ['driver_runs_driver_run_id_number_index' => new IndexFact('driver_runs', false, firstColumn: new Some('driver_run_id'))];

        $this->assertSame([], PlanFaults::of($plan, $indexes));
    }

    public function test_a_condition_that_skips_the_first_column_of_the_index_is_a_fault(): void
    {
        $plan = [
            'Node Type' => 'Index Scan',
            'Index Name' => 'driver_runs_driver_run_id_number_index',
            'Index Cond' => '(number = $1)',
        ];

        $indexes = ['driver_runs_driver_run_id_number_index' => new IndexFact('driver_runs', false, firstColumn: new Some('driver_run_id'))];

        $faults = PlanFaults::of($plan, $indexes);

        $this->assertCount(1, $faults);
        $this->assertSame(PlanFaultType::SkipsFirstColumn, $faults[0]->type);
    }

    public function test_a_skip_is_no_fault_when_another_index_of_the_table_begins_with_the_column(): void
    {
        $plan = ['Node Type' => 'Index Scan', 'Index Name' => 'readers_unique', 'Index Cond' => '(actor_id = $1)'];
        $fitting = new IndexFact('message_readers', false, ['message_id', 'actor_id'], firstColumn: new Some('message_id'));
        $other = new IndexFact('message_readers', false, ['created_at'], firstColumn: new Some('message_id'));

        $this->assertSame([], PlanFaults::of($plan, ['readers_unique' => $fitting]));
        $this->assertCount(1, PlanFaults::of($plan, ['readers_unique' => $other]));
    }

    public function test_rows_asked_for_by_their_id_are_no_fault_in_whatever_order_a_small_table_is_read(): void
    {
        $fact = new IndexFact('agents', false, [], ['id', 'number'], new Some('number'));
        $byId = ['Node Type' => 'Index Scan', 'Index Name' => 'agents_number', 'Filter' => '(agents.id = ANY ((InitPlan 2).col1))'];
        $byStatus = [...$byId, 'Filter' => "(agents.status = 'open')"];

        $this->assertSame([], PlanFaults::of($byId, ['agents_number' => $fact]));
        $this->assertCount(1, PlanFaults::of($byStatus, ['agents_number' => $fact]));
    }

    public function test_a_column_that_only_contains_the_name_of_the_first_column_is_a_skip(): void
    {
        $plan = ['Node Type' => 'Index Scan', 'Index Name' => 'runs_index', 'Index Cond' => '(run_actor_id = $1)'];

        $faults = PlanFaults::of($plan, ['runs_index' => new IndexFact('runs', false, firstColumn: new Some('actor_id'))]);

        $this->assertCount(1, $faults);
        $this->assertSame(PlanFaultType::SkipsFirstColumn, $faults[0]->type);
    }

    public function test_a_partial_index_is_not_judged_by_its_columns(): void
    {
        $plan = ['Node Type' => 'Index Scan', 'Index Name' => 'open_tasks_index', 'Filter' => '(status = $1)'];

        $this->assertSame([], PlanFaults::of($plan, ['open_tasks_index' => new IndexFact('tasks', true, firstColumn: new Some('project_id'))]));
    }

    public function test_an_index_the_database_does_not_name_is_not_judged(): void
    {
        $plan = ['Node Type' => 'Index Scan', 'Index Name' => 'unknown_index', 'Filter' => '(status = $1)'];

        $this->assertSame([], PlanFaults::of($plan, []));
    }

    public function test_a_bitmap_index_scan_is_judged_by_the_table_of_its_index(): void
    {
        $plan = [
            'Node Type' => 'Bitmap Heap Scan',
            'Relation Name' => 'messages',
            'Plans' => [
                ['Node Type' => 'Bitmap Index Scan', 'Index Name' => 'messages_inbox_index', 'Index Cond' => '(id = $1)'],
            ],
        ];

        $indexes = ['messages_inbox_index' => new IndexFact('messages', false, firstColumn: new Some('inbox_id'))];

        $faults = PlanFaults::of($plan, $indexes);

        $this->assertCount(1, $faults);
        $this->assertSame('messages', $faults[0]->table);
        $this->assertSame(PlanFaultType::SkipsFirstColumn, $faults[0]->type);
    }

    public function test_a_fault_under_a_join_is_found_in_its_children(): void
    {
        $plan = [
            'Node Type' => 'Nested Loop',
            'Plans' => [
                ['Node Type' => 'Seq Scan', 'Relation Name' => 'agents'],
                ['Node Type' => 'Seq Scan', 'Relation Name' => 'driver_runs', 'Filter' => '(actor_id = agents.actor_id)'],
            ],
        ];

        $faults = PlanFaults::of($plan, []);

        $this->assertSame(['agents', 'driver_runs'], array_map(static fn (PlanFault $fault): string => $fault->table, $faults));
    }

    public function test_the_indexes_of_a_plan_are_named_once_each(): void
    {
        $plan = [
            'Node Type' => 'Nested Loop',
            'Plans' => [
                ['Node Type' => 'Index Scan', 'Index Name' => 'runs_index'],
                ['Node Type' => 'Index Only Scan', 'Index Name' => 'runs_index'],
                ['Node Type' => 'Index Scan', 'Index Name' => 'agents_pkey'],
            ],
        ];

        $this->assertSame(['runs_index', 'agents_pkey'], PlanFaults::indexNamesIn($plan));
    }

    /**
     * The faults of the agents read in the order of their parents, joined with what the other side gives.
     *
     * @param  array<string, mixed>  $otherSide  a node of a plan
     * @param  string  $condition
     * @return list<PlanFault>
     */
    private function faultsOfJoinWith(array $otherSide, string $condition): array
    {
        $agents = [
            'Node Type' => 'Materialize',
            'Plans' => [['Node Type' => 'Index Scan', 'Index Name' => 'agents_parent_id_id_index']],
        ];

        $join = [
            'Node Type' => 'Merge Join',
            'Merge Cond' => $condition,
            'Plans' => [$otherSide, $agents],
        ];

        return PlanFaults::of($join, [
            'agents_parent_id_id_index' => new IndexFact('agents', false, firstColumn: new Some('parent_id')),
            'driver_runs_actor_id_index' => new IndexFact('driver_runs', false, firstColumn: new Some('actor_id')),
        ]);
    }
}
