<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\OverviewReader;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Models\Plan;
use Domain\Plans\Overview\PlanOverviewSection;
use Domain\Plans\Overview\WorkedPlanSection;
use Domain\Plans\Resources\PlanResource;
use Domain\Plans\Support\PlanOverviewReader;
use Domain\Plans\Tests\Support\SeedsPlans;
use Domain\Plans\Tests\Support\StartsPlans;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Resources\TaskResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CopiesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(WorkedPlanSection::class)]
final class WorkedPlanSectionTest extends EngineTestCase
{
    use CopiesRecords;
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsPlans;
    use StartsPlans;

    public function test_the_started_plan_comes_whole_and_the_others_by_their_title(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $started = $this->planOf($agent, 'Paint the house');

        $this->planOf($agent, 'Mow the lawn');

        $this->startPlan($started->id);

        $whole = $this->app->make(WorkedPlanSection::class)->linesFor($agent);
        [$title] = $this->app->make(PlanOverviewSection::class)->linesFor($agent);

        $this->assertContains('brief: Brief of Paint the house', $whole);
        $this->assertStringContainsString('Mow the lawn', $title);
        $this->assertStringNotContainsString('Brief of', $title);
    }

    public function test_the_ended_tasks_of_the_plan_are_only_counted_per_phase(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $plan = $this->planOf($agent, 'Paint the house');

        $done = $this->asActor($agent, function () use ($plan): TaskResource {
            $phase = $this->phaseOf($plan);

            $done = $this->taskIn($phase, 'Buy paint');

            $this->taskIn($phase, 'Paint the door');

            return $done;
        });

        $this->startPlan($plan->id);

        $complete = new UpdateTaskCommand($done->id, UpdateTaskData::fromTaskStatus(TaskStatus::Completed));

        $this->asActor($agent, fn (): TaskResource => $this->dispatch($complete));

        $whole = implode("\n", $this->app->make(WorkedPlanSection::class)->linesFor($agent));

        $this->assertStringNotContainsString('Buy paint', $whole);
        $this->assertStringContainsString('Paint the door', $whole);
        $this->assertStringContainsString(trans_choice('plans.overview.ended_tasks', 1), $whole);
        $this->assertStringContainsString('Buy paint', json_encode($this->app->make(PlanOverviewReader::class)->overviewOf($plan->id)));
    }

    public function test_the_plans_other_agents_work_on_are_not_read(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $other = $this->agentActor();

        foreach (['Paint the house', 'Mow the lawn', 'Fix the gate'] as $title) {
            $this->startPlan($this->planOf($other, $title)->id);
        }

        $read = [];

        Event::listen('eloquent.retrieved: '.Plan::class, static function (Plan $plan) use (&$read): void {
            $read[] = $plan->title;
        });

        $this->assertSame([], $this->app->make(WorkedPlanSection::class)->linesFor($agent));
        $this->assertSame([], $read);
    }

    public function test_one_overview_looks_once_for_the_plan_the_agent_works_on(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        $this->startPlan($this->planOf($agent, 'Paint the house')->id);

        $queries = $this->queriesOn('plans', fn () => $this->app->make(OverviewReader::class)->textsFor($agent));
        $looked = preg_grep('/"status" in \(\?\) and "plans"\."id" in/', $queries);

        $this->assertCount(1, $looked);
    }

    public function test_more_tasks_than_one_query_reads_come_whole_and_their_places_are_read_once_in_parts(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $plan = $this->planOf($agent, 'Paint the house');
        $task = $this->asActor($agent, fn (): TaskResource => $this->taskIn($this->phaseOf($plan), 'Buy paint'));

        $this->startPlan($plan->id);
        $this->fillPhaseWithCopiesOf($task, 500);

        $lines = [];
        $work = function () use ($agent, &$lines): void {
            $lines = $this->app->make(WorkedPlanSection::class)->linesFor($agent);
        };

        $queries = $this->queriesOn('plan_phase_tasks', $work);

        $this->assertStringContainsString('The last pot', implode("\n", $lines));
        $this->assertCount(2, preg_grep('/^select "plan_phase_tasks"/', $queries));
    }

    /**
     * Puts that many copies of the task after it in its phase, the last one with a title of its own.
     */
    #[WritesRecords('more tasks in a phase than a test has time to add one by one')]
    private function fillPhaseWithCopiesOf(TaskResource $task, int $count): void
    {
        $place = (array) DB::table('plan_phase_tasks')->where('task_id', $task->id)->first();
        $taskIds = $this->copyRecord('tasks', $task->id, $count);
        $places = [];

        foreach ($taskIds as $at => $taskId) {
            $id = strtolower((string) Str::ulid());
            $places[] = [...$place, 'id' => $id, 'task_id' => $taskId, 'position' => $at + 2];
        }

        DB::table('plan_phase_tasks')->insert($places);
        DB::table('tasks')->where('id', end($taskIds))->update(['title' => 'The last pot']);
    }

    private function planOf(Actor $agent, string $title): PlanResource
    {
        $data = CreatePlanData::new(title: $title, brief: "Brief of {$title}");

        return $this->asActor($agent, fn (): PlanResource => $this->dispatch(new CreatePlanCommand($data)));
    }
}
