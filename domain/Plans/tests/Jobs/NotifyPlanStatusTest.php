<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Jobs;

use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Jobs\NotifyPlanStatus;
use Domain\Plans\Models\Plan;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(NotifyPlanStatus::class)]
final class NotifyPlanStatusTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    #[WritesRecords('more plans than a test has time to create')]
    public function test_a_status_notice_does_not_read_the_plan_again(): void
    {
        $this->actor();
        $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Plan', brief: 'Work')));

        DB::statement(<<<'SQL'
            insert into plans (id, actor_id, main_actor_id, number, title, status)
            select lpad(n::text, 26, 'e'), ?, ?, 1000 + n, 'Plan', 'draft'
            from generate_series(1, 1001) as n
            SQL, [$plan->actorId, $plan->actorId]);

        $model = Plan::query()->whereKey($plan->id)->firstOrFail();
        $job = new NotifyPlanStatus($model->asResource());
        $queries = $this->queriesOn('plans', fn () => $this->app->call([$job, 'handle']));

        $this->assertCount(0, $queries);
    }
}
