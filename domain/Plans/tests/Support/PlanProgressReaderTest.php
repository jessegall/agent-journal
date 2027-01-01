<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Support;

use Domain\Plans\Models\Plan;
use Domain\Plans\Support\PlanProgressReader;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(PlanProgressReader::class)]
final class PlanProgressReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsPlans;

    #[WritesRecords('more phase places than a test has time to create')]
    public function test_a_large_plan_reads_each_phase_place_without_repeating_earlier_parts(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);

        DB::statement(<<<'SQL'
            insert into tasks (id, actor_id, number, title, status, created_at, updated_at)
            select lpad(n::text, 26, 'f'), ?, 1000 + n, 'Task', 'open', now(), now()
            from generate_series(1, 1001) as n
            SQL, [$plan->actorId]);

        DB::statement(<<<'SQL'
            insert into plan_phase_tasks (id, plan_id, phase_id, task_id, position)
            select lpad(n::text, 26, 'e'), ?, ?, lpad(n::text, 26, 'f'), n
            from generate_series(1, 1001) as n
            SQL, [$plan->id, $phase->id]);

        $model = Plan::query()->whereKey($plan->id)->firstOrFail();
        $reader = $this->app->make(PlanProgressReader::class);
        $read = $this->recordsReadFrom('plan_phase_tasks', fn () => $reader->count([$model]));

        $this->assertCount(1001, $model->taskIds());
        $this->assertLessThan(1100, $read);
    }
}
