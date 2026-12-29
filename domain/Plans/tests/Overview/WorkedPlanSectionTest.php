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
use Domain\Plans\Tests\Support\StartsPlans;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(WorkedPlanSection::class)]
final class WorkedPlanSectionTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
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

    private function planOf(Actor $agent, string $title): PlanResource
    {
        $data = CreatePlanData::new(title: $title, brief: "Brief of {$title}");

        return $this->asActor($agent, fn (): PlanResource => $this->dispatch(new CreatePlanCommand($data)));
    }
}
