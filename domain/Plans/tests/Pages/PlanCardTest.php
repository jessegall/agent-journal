<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Pages;

use App\Engine\Records\RecordReference;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\PlanCardData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Http\PlanCard;
use Domain\Plans\Models\Plan;
use Domain\Plans\Tests\Support\StartsPlans;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PlanCard::class)]
final class PlanCardTest extends EngineTestCase
{
    use StartsPlans;

    public function test_a_task_moves_from_testing_to_done_in_the_plan_card(): void
    {
        $this->actor();

        $planId = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Dock', brief: 'Cards.')))->id;

        $phaseId = $this->dispatch(
            new CreatePhaseCommand($planId, CreatePhaseData::new(title: 'First', goal: 'Works.')),
        )->id;

        $taskIds = [];

        foreach (range(1, 2) as $ignored) {
            $taskIds[] = $this->dispatch(
                new CreateTaskCommand(CreateTaskData::new(title: 'Fix', brief: 'It drops.')),
            )->id;
        }

        foreach ($taskIds as $taskId) {
            $this->dispatch(new AddPhaseTaskCommand($planId, $phaseId, $taskId));
        }

        $before = $this->cardOf($planId)->value?->text->get();

        $this->dispatch(new UpdateTaskCommand($taskIds[0], UpdateTaskData::new(status: TaskStatus::Testing)));
        $testingCard = $this->cardOf($planId);
        $testing = $testingCard->progress;
        $this->assertSame([0, 1, 2], [$testing->done, $testing->testing, $testing->total]);
        $this->assertSame('0 done · 1 testing · 2', $testingCard->value?->text->get());

        $this->dispatch(new UpdateTaskCommand($taskIds[0], UpdateTaskData::new(status: TaskStatus::Completed)));

        $finished = $this->cardOf($planId);
        $after = $finished->value?->text->get();
        $this->assertSame(
            [1, 0, 2],
            [$finished->progress->done, $finished->progress->testing, $finished->progress->total],
        );

        $this->assertSame('0 done · 2', $before);
        $this->assertSame('1 done · 2', $after);

        $this->assertSame(PlanStatus::Draft->label(), $this->cardOf($planId)->badge->label);

        $this->dispatch(new UpdateTaskCommand($taskIds[1], UpdateTaskData::new(status: TaskStatus::Cancelled)));
        $cancelled = $this->cardOf($planId)->progress;
        $this->assertSame([1, 0, 1], [$cancelled->done, $cancelled->testing, $cancelled->total]);
        $this->assertSame('1 done · 1', $cancelled->line);
    }

    public function test_an_ended_plan_is_an_ended_card_and_three_plans_are_read_at_once(): void
    {
        $this->actor();

        $planIds = [];

        foreach (range(1, 3) as $ignored) {
            $planId = $this->dispatch(
                new CreatePlanCommand(CreatePlanData::new(title: 'Dock', brief: 'Cards.')),
            )->id;
            $planIds[] = $planId;
            $phase = $this->dispatch(
                new CreatePhaseCommand($planId, CreatePhaseData::new(title: 'Build', goal: 'Works.')),
            );
            $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix', brief: 'It drops.')));

            $this->dispatch(new AddPhaseTaskCommand($planId, $phase->id, $task->id));
        }

        $this->dispatch(new UpdatePlanCommand($planIds[0], UpdatePlanData::new(status: PlanStatus::Cancelled)));

        $references = array_map(RecordReference::to(Plan::class, ?), $planIds);

        DB::enableQueryLog();

        $cards = $this->domain(RecordCardRegistry::class)->cardsOf($references);

        $this->assertCount(3, DB::getQueryLog());
        $taskReads = array_filter(
            DB::getQueryLog(),
            static fn (array $query): bool => str_contains($query['query'], 'from "tasks"'),
        );
        $this->assertCount(1, $taskReads);

        $events = implode(' ', $this->domain(RecordCardRegistry::class)->eventsOf($references));

        $this->assertStringContainsString('TaskRecordEvent@', $events);
        $this->assertStringNotContainsString('TaskEvent@', $events);
        $this->assertSame(RecordCardStatus::Ended, $cards[$references[0]->toText()]->status);
        $this->assertSame(RecordCardStatus::Open, $cards[$references[1]->toText()]->status);
    }

    public function test_a_plan_names_the_task_that_goes_on_and_the_one_that_is_next_in_the_order_of_its_phases(): void
    {
        $this->actor();

        $planId = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Dock', brief: 'Cards.')))->id;

        foreach (['Read', 'Draw', 'Try'] as $title) {
            $phase = $this->dispatch(
                new CreatePhaseCommand($planId, CreatePhaseData::new(title: $title, goal: 'Works.')),
            );

            $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: $title, brief: 'It drops.')));

            $this->dispatch(new AddPhaseTaskCommand($planId, $phase->id, $task->id));

            $taskIds[$title] = $task->id;
        }

        $this->approvePlan($planId);

        $this->dispatch(new UpdateTaskCommand($taskIds['Read'], UpdateTaskData::new(status: TaskStatus::Cancelled)));
        $this->dispatch(new UpdateTaskCommand($taskIds['Draw'], UpdateTaskData::new(status: TaskStatus::Started)));

        $card = $this->cardOf($planId);

        $this->assertSame([0, 2], [$card->progress->done, $card->progress->total]);
        $this->assertSame('Draw', $card->currentTask->get());
        $this->assertSame('Try', $card->nextTask->get());

        $this->dispatch(new DeleteTaskCommand($taskIds['Try']));

        $this->assertTrue($this->cardOf($planId)->nextTask->isEmpty());
    }

    /**
     * The card of the plan.
     */
    private function cardOf(string $planId): PlanCardData
    {
        $reference = RecordReference::to(Plan::class, $planId);
        $card = $this->domain(RecordCardRegistry::class)->cardsOf([$reference])[$reference->toText()];

        $this->assertInstanceOf(PlanCardData::class, $card);

        return $card;
    }
}
