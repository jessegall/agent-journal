<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Overview;

use App\Engine\Overview\ShortList;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Overview\PlanOverviewSection;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CopiesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(PlanOverviewSection::class)]
final class PlanOverviewSectionTest extends EngineTestCase
{
    use CopiesRecords;

    public function test_the_first_plans_are_named_and_the_others_counted(): void
    {
        $actor = $this->actor();
        $data = CreatePlanData::new(title: 'Mow the lawn', brief: 'Every week.');
        $plan = $this->dispatch(new CreatePlanCommand($data));
        $section = $this->app->make(PlanOverviewSection::class);

        $this->copyRecord('plans', $plan->id, ShortList::LIMIT - 1);
        $this->assertCount(ShortList::LIMIT, $section->linesFor($actor));

        $this->copyRecord('plans', $plan->id, 1);

        $lines = $section->linesFor($actor);

        $this->assertCount(ShortList::LIMIT + 1, $lines);
        $this->assertSame(trans_choice('plans.overview.left_out', 1), array_last($lines));
    }
}
