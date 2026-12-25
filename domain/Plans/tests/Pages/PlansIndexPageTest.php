<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Pages;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use Domain\Autofill\AutofillDomain;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Http\Pages\PlansIndexPage;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Resources\TaskResource;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;
use Tests\Support\FillsListPages;

#[PageTest(PlansIndexPage::class)]
final class PlansIndexPageTest extends EngineTestCase
{
    use FillsListPages;
    use SeedsAccounts;

    public function test_the_plans_show_newest_number_first(): void
    {
        $this->plan();

        $newest = $this->plan();

        $this->get('/plans')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Plans')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    public function test_without_autofill_the_landing_page_offers_no_agent(): void
    {
        $this->actor();

        config(['journal.domains' => array_values(array_diff(config('journal.domains'), [AutofillDomain::class]))]);

        $this->restartDomains();

        $this->get('/plans')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('landing.ways', 1)
            ->where('landing.ways.0.title', __('plans.landing.write.label')));
    }

    public function test_the_page_offers_a_new_plan_and_sends_its_form(): void
    {
        $this->actor();

        $this->codexAccount('Work');

        $this->get('/plans')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.actions.primary.label', __('plans.actions.label'))
            ->where('frame.actions.primary.dialog.key', DialogReferenceData::to(CreatePlanCommand::class)->key)
            ->where('frame.forms.0.dialog.key', DialogReferenceData::to(CreatePlanCommand::class)->key)
            ->where('frame.forms.0.url', ReaderActionAddress::withoutRecord(CreatePlanCommand::class))
            ->where('frame.forms.0.fields.0.name', 'title')
            ->where('frame.forms.0.fields.1.name', 'brief')
            ->where('frame.empty.title', __('plans.empty_notice.title'))
            ->where('landing.ways.0.action.dialog.key', DialogReferenceData::to(CreatePlanCommand::class)->key)
            ->where('landing.ways.0.line', __('plans.landing.write.line'))
            ->where('landing.ways.1.title', __('autofill.way.label'))
            ->where('landing.ways.1.line', __('autofill.way.line'))
            ->where('landing.ways.1.action.isDrafted', true));
    }

    public function test_sending_the_new_plan_form_creates_the_plan_and_opens_it(): void
    {
        $this->actor();

        $values = [
            'title' => 'Ship it',
            'brief' => 'Release 6.',
        ];

        $address = ReaderActionAddress::withoutRecord(CreatePlanCommand::class);
        $response = $this->from('/plans')->post($address, $values);

        $plan = Plan::query()->firstOrFail();
        $created = $plan->asResource();

        $response->assertRedirect(route('plans.show', $plan->id))->assertInertiaFlash(
            'notice',
            $created->createdNotice(),
        );

        $this->assertSame([$values['title'], $values['brief']], [$plan->title, $plan->brief->get()]);
    }

    public function test_the_landing_page_lists_the_drafts(): void
    {
        $plan = $this->plan();

        $this->get('/plans')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('landing.sections.0.title', __('plans.landing.drafts'))
            ->where('landing.sections.0.count', 1)
            ->where('landing.sections.0.lines.0.text', 'Ship it')
            ->where('landing.sections.0.lines.0.action.href', route('plans.show', $plan->id)));
    }

    public function test_a_section_of_the_landing_page_shows_a_few_plans_and_counts_them_all(): void
    {
        foreach (range(1, 6) as $_) {
            $this->plan();
        }

        $this->get('/plans')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('landing.sections.0.count', 6)
            ->has('landing.sections.0.lines', 5));
    }

    public function test_a_plan_item_shows_done_and_testing_tasks_separately(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $done = $this->task();
        $testing = $this->task();

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $done->id));
        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $testing->id));

        $this->dispatch(
            new UpdateTaskCommand($done->id, UpdateTaskData::new(status: TaskStatus::Completed, outcome: 'Fixed.')),
        );
        $this->dispatch(new UpdateTaskCommand($testing->id, UpdateTaskData::new(status: TaskStatus::Testing)));

        $this->get('/plans')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.label', "Plan {$plan->number} · Ship it")
            ->where('results.items.0.line', '1 of 2 tasks done')
            ->where('results.items.0.progress.done', 1)
            ->where('results.items.0.progress.testing', 1)
            ->where('results.items.0.progress.total', 2));
    }

    public function test_a_plan_counts_its_tasks_as_they_are_now(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $finished = $this->task();
        $deleted = $this->task();
        $tasks = $this->domain(TasksApi::class);

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $finished->id));
        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $deleted->id));
        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $this->task()->id));

        $this->dispatch(
            new UpdateTaskCommand($finished->id, UpdateTaskData::new(status: TaskStatus::Completed, outcome: 'Fixed.')),
        );

        $this->dispatch(new DeleteTaskCommand($deleted->id));

        $line = __('plans.progress_line.of_tasks_done', [
            'finished_task_count' => 1,
            'task_count' => 2,
        ]);

        $this->get('/plans')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.line', $line));

        $this->get("/plans/{$plan->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.facts.0', $line)
            ->etc());
    }

    private function plan(): PlanResource
    {
        $this->actor();

        return $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Ship it', brief: 'Release 6.')));
    }

    private function phaseOf(PlanResource $plan): PhaseResource
    {
        return $this->dispatch(
            new CreatePhaseCommand($plan->id, CreatePhaseData::new(title: 'Build', goal: 'It runs.')),
        );
    }

    private function task(): TaskResource
    {
        $this->actor();

        return $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')));
    }

    public function test_the_plans_stand_in_the_sections_of_the_panel_beside_a_chat(): void
    {
        $cancelled = $this->planWith(PlanStatus::Cancelled);
        $olderDraft = $this->plan();
        $awaiting = $this->planWith(PlanStatus::AwaitingApproval);
        $newerDraft = $this->plan();

        $this->get('/plans')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items', fn (Collection $items): bool => $items->pluck('key')->all() === [
                $awaiting->id,
                $newerDraft->id,
                $olderDraft->id,
                $cancelled->id,
            ])
            ->where('results.sections', fn (Collection $sections): bool => $sections->pluck('total', 'label')->all() === [
                __('plans.status.label.awaiting_approval') => 1,
                __('plans.status.label.draft') => 2,
                __('plans.status.group.ended') => 1,
            ])
            ->where('results.sections.0.isFolded', false)
            ->where('results.sections.2.isFolded', true));
    }

    public function test_a_section_goes_on_on_the_second_page_with_its_full_count(): void
    {
        $cancelled = $this->planWith(PlanStatus::Cancelled);
        $oldest = $this->plan();

        $this->addRecordsLike(Plan::class, $oldest->id, 49);

        $awaiting = $this->planWith(PlanStatus::AwaitingApproval);

        $this->get('/plans')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 50)
            ->where('results.items.0.key', $awaiting->id));

        $this->get('/plans?page=2')->assertInertia(fn (AssertableInertia $page) => $page
            ->where(
                'results.items',
                fn (Collection $items): bool => $items->pluck('key')->all() === [$oldest->id, $cancelled->id],
            )
            ->where('results.sections', fn (Collection $sections): bool => $sections->pluck('total', 'key')->all() === [
                PlanStatus::AwaitingApproval->value => 1,
                PlanStatus::Draft->value => 50,
                PlanStatus::Completed->value => 1,
            ]));
    }

    public function test_a_search_leaves_only_the_sections_of_what_it_finds(): void
    {
        $this->planWith(PlanStatus::Cancelled);

        $draft = $this->dispatch(
            new CreatePlanCommand(CreatePlanData::new(title: 'Open the shop', brief: 'In March.')),
        );

        $this->get('/plans?search=shop')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.items.0.key', $draft->id)
            ->has('results.sections', 1)
            ->where('results.sections.0.key', PlanStatus::Draft->value)
            ->where('results.sections.0.total', 1));
    }

    private function planWith(PlanStatus $status): PlanResource
    {
        return $this->dispatch(new UpdatePlanCommand($this->plan()->id, UpdatePlanData::fromPlanStatus($status)));
    }
}
