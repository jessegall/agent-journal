<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Pages;

use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Http\Pages\PlanTasksPage;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PlanTasksPage::class)]
final class PlanTasksPageTest extends EngineTestCase
{
    public function test_the_tasks_list_shows_only_the_tasks_the_plan_holds(): void
    {
        $this->actor();

        $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Ship it', brief: 'Release 6.')));

        $phase = $this->dispatch(
            new CreatePhaseCommand($plan->id, CreatePhaseData::new(title: 'Build', goal: 'It runs.')),
        );

        $planned = $this->task('Fix the socket');

        $this->task('Write the notes');

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $planned->id));

        $this->get(route('plans.tasks', $plan->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', __('tasks.title'))
            ->where('hasTopBar', true)
            ->where('breadcrumbs.0.href', route('plans.index'))
            ->where('breadcrumbs.1.label', $plan->title)
            ->where('breadcrumbs.1.href', route('plans.show', $plan->id))
            ->has('results.items', 1)
            ->where('results.items.0.key', $planned->id)
            ->where('landing.line', str_contains(?, __('tasks.landing.line.open', ['count' => 1])))
            ->has('landing.sections', 1)
            ->has('landing.sections.0.lines', 1)
            ->where('landing.sections.0.lines.0.text', 'Fix the socket'));
    }

    public function test_a_plan_without_tasks_lists_none(): void
    {
        $this->actor();

        $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Ship it', brief: 'Release 6.')));

        $this->task('Fix the socket');

        $this->get(route('plans.tasks', $plan->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 0));
    }

    public function test_an_unknown_plan_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/plans/01JABCDEFGHJKMNPQRSTVWXYZ0/tasks')->assertNotFound();
    }

    /**
     * A new task with the title.
     */
    private function task(string $title): TaskResource
    {
        return $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: $title, brief: 'It drops.')));
    }
}
