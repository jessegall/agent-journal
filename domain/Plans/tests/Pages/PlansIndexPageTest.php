<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Http\Pages\PlansIndexPage;
use Domain\Plans\PlansDomain;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksDomain;
use Inertia\Testing\AssertableInertia;

#[Tests(PlansIndexPage::class)]
final class PlansIndexPageTest extends EngineTestCase
{
    public function test_the_plans_show_newest_number_first(): void
    {
        $this->plan();
        $newest = $this->plan();

        $this->get('/plans')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('plans/Index')
            ->where('frame.title', 'Plans')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    private function plan(): PlanResource
    {
        return $this->domain(PlansDomain::class)->create($this->actor(), new CreatePlanData('Ship it', 'Release 6.'));
    }

    private function phaseOf(PlanResource $plan): PhaseResource
    {
        return $this->domain(PlansDomain::class)->createPhase($this->actor(), $plan->id, new CreatePhaseData('Build', 'It runs.'));
    }

    private function task(): TaskResource
    {
        return $this->domain(TasksDomain::class)->create($this->actor(), new CreateTaskData('Fix the socket', 'It drops.'));
    }
}
