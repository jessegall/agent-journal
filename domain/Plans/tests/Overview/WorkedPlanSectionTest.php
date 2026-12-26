<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Overview;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Overview\PlanOverviewSection;
use Domain\Plans\Overview\WorkedPlanSection;
use Domain\Plans\Resources\PlanResource;
use Domain\Plans\Tests\Support\StartsPlans;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(WorkedPlanSection::class)]
final class WorkedPlanSectionTest extends EngineTestCase
{
    use SeedsAccounts;
    use StartsPlans;

    public function test_the_started_plan_comes_whole_and_the_others_by_their_title(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $started = $this->planOf($agent, 'Paint the house');

        $this->planOf($agent, 'Mow the lawn');
        $this->startPlan($started->id);

        [$whole] = $this->app->make(WorkedPlanSection::class)->linesFor($agent);
        [$title] = $this->app->make(PlanOverviewSection::class)->linesFor($agent);

        $this->assertSame('Brief of Paint the house', json_decode($whole, true, flags: JSON_THROW_ON_ERROR)['brief']);
        $this->assertStringContainsString('Mow the lawn', $title);
        $this->assertStringNotContainsString('Brief of', $title);
    }

    private function planOf(Actor $agent, string $title): PlanResource
    {
        $data = CreatePlanData::new(title: $title, brief: "Brief of {$title}");

        return $this->asActor($agent, fn (): PlanResource => $this->dispatch(new CreatePlanCommand($data)));
    }
}
