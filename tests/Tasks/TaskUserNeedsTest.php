<?php

declare(strict_types=1);

namespace Tests\Tasks;

use App\Engine\Options\Some;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskReceivers;
use Domain\Tasks\Support\TaskUserNeeds;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TaskUserNeeds::class)]
final class TaskUserNeedsTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_task_that_waits_for_a_question_needs_a_user_and_offers_to_answer(): void
    {
        $this->actor();
        $data = CreateQuestionData::new(title: 'Which database?', context: 'Postgres or SQLite.');
        $question = $this->dispatch(new CreateQuestionCommand($data));
        $task = $this->blockedOn("question:{$question->id}");

        $this->assertSame([$task], Task::query()->needingUser()->pluck('id')->all());

        $this->get("/tasks/{$task}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.notices.0.text', 'Which database?')
            ->where('reader.notices.0.action.label', __('questions.task_wait.answer'))
            ->where('reader.notices.0.action.href', route('questions.show', $question->id)));
    }

    public function test_a_task_that_waits_for_a_plan_needs_a_user_only_while_the_plan_awaits_approval(): void
    {
        $this->actor();
        $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Release 6', brief: 'All of it.')));
        $task = $this->blockedOn("plan:{$plan->id}");

        $this->assertSame([], Task::query()->needingUser()->pluck('id')->all());

        $this->dispatch(new UpdatePlanCommand($plan->id, UpdatePlanData::fromPlanStatus(PlanStatus::AwaitingApproval)));

        $this->assertSame([$task], Task::query()->needingUser()->pluck('id')->all());

        $this->get("/tasks/{$task}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.notices.0.text', 'Release 6')
            ->where('reader.notices.0.action.label', __('plans.task_wait.approve')));
    }

    public function test_a_task_given_to_a_user_in_a_plan_nobody_approved_is_not_their_turn(): void
    {
        $user = $this->actor();
        $data = CreateTaskData::new(title: 'Ship the release', holder: $user->actorId());
        $task = $this->asActor($this->agentActor(), fn (): string => $this->dispatch(new CreateTaskCommand($data))->id);
        $viewer = new Some($user->actorId());

        $this->assertSame([$task], Task::query()->needingUser($viewer)->pluck('id')->all());

        $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Release 6', brief: 'All of it.')));
        $phase = $this->dispatch(
            new CreatePhaseCommand($plan->id, CreatePhaseData::new(title: 'Build', goal: 'It runs.')),
        );
        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $task));

        $this->assertSame([], Task::query()->needingUser($viewer)->pluck('id')->all());
    }

    /**
     * The id of a task of an agent, blocked until the record lets it go on.
     */
    private function blockedOn(string $record): string
    {
        $data = CreateTaskData::new(title: 'Fix the socket', holder: TaskReceivers::ANYONE);
        $id = $this->dispatch(new CreateTaskCommand($data))->id;

        $this->dispatch(new AssignTaskCommand($id, AssignTaskData::new($this->agentActor()->actorId())));
        $this->dispatch(new BlockTaskCommand($id, BlockTaskData::new('Later.', [$record])));

        return $id;
    }
}
