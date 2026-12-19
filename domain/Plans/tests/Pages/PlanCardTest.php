<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Pages;

use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Data\PlanCardData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Http\PlanCard;
use Domain\Plans\Models\Plan;
use Domain\Plans\PlansApi;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\TasksApi;
use Illuminate\Support\Facades\DB;

#[Tests(PlanCard::class)]
final class PlanCardTest extends EngineTestCase
{
    public function test_a_plan_shows_how_many_tasks_are_done_and_the_number_moves_when_one_closes(): void
    {
        $this->actor();

        $planId = $this->domain(PlansApi::class)->create(title: 'Dock', brief: new Some('Cards.'))->id;

        $phaseId = $this->domain(PlansApi::class)->createPhase($planId, title: 'First', goal: 'Works.')->id;

        $taskIds = [];

        foreach (range(1, 2) as $ignored) {
            $taskIds[] = $this->domain(TasksApi::class)->create(title: 'Fix', brief: new Some('It drops.'))->id;
        }

        foreach ($taskIds as $taskId) {
            $this->dispatch(new AddPhaseTaskCommand($planId, $phaseId, $taskId));
        }

        $before = $this->cardOf($planId)->value?->text->get();

        $this->domain(TasksApi::class)->update($taskIds[0], status: TaskStatus::Cancelled);

        $after = $this->cardOf($planId)->value?->text->get();

        $this->assertSame(__('plans.progress_line.of_tasks_done', [
            'finished_task_count' => 0,
            'task_count' => 2,
        ]), $before);

        $this->assertSame(__('plans.progress_line.of_tasks_done', [
            'finished_task_count' => 1,
            'task_count' => 2,
        ]), $after);

        $this->assertSame(PlanStatus::Draft->label(), $this->cardOf($planId)->badge->label);
    }

    public function test_an_ended_plan_is_an_ended_card_and_three_plans_are_read_at_once(): void
    {
        $this->actor();

        $planIds = [];

        foreach (range(1, 3) as $ignored) {
            $planIds[] = $this->domain(PlansApi::class)->create(title: 'Dock', brief: new Some('Cards.'))->id;
        }

        $this->domain(PlansApi::class)->update($planIds[0], status: PlanStatus::Cancelled);

        $references = array_map(RecordReference::to(Plan::class, ?), $planIds);

        DB::enableQueryLog();

        $cards = $this->domain(RecordCardRegistry::class)->cardsOf($references);

        $this->assertCount(2, DB::getQueryLog());
        $this->assertSame(RecordCardStatus::Ended, $cards[$references[0]->toText()]->status);
        $this->assertSame(RecordCardStatus::Open, $cards[$references[1]->toText()]->status);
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
