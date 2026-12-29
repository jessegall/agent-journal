<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskReceivers;
use Domain\Tasks\Support\TaskUserNeeds;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(TaskUserNeeds::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class TaskUserNeedsTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsInbox;

    public function test_a_blocked_task_that_names_nothing_it_waits_for_needs_a_user(): void
    {
        $this->actor();
        $task = $this->agentTask($this->agentActor());
        $this->block($task, BlockTaskData::new('Stuck.'));

        $this->assertNeeding([$task]);
    }

    public function test_a_task_the_user_has_needs_them_while_it_is_in_testing_or_blocked_or_was_given_to_them(): void
    {
        $user = $this->actor();
        $awaited = $this->anyonesTask();
        $testing = $this->userTask($user);
        $blocked = $this->userTask($user);
        $this->userTask($user);
        $given = $this->asActor($this->agentActor(), fn (): string => $this->userTask($user));

        $this->moveTo($testing, TaskStatus::Testing);
        $this->block($blocked, BlockTaskData::new('Later.', ["task:{$awaited}"]));

        $this->assertNeeding([$testing, $blocked, $given]);
    }

    public function test_an_agents_testing_and_waiting_tasks_need_nobody(): void
    {
        $this->actor();
        $agent = $this->agentActor();
        $awaited = $this->anyonesTask();
        $testing = $this->agentTask($agent);
        $waiting = $this->agentTask($agent);
        $timed = $this->agentTask($agent);

        $this->moveTo($testing, TaskStatus::Testing);
        $this->block($waiting, BlockTaskData::new('Later.', ["task:{$awaited}"]));
        $this->block($timed, BlockTaskData::new('Later.', until: now()->addHour()->toIso8601String()));

        $this->assertNeeding([]);
    }

    public function test_the_landing_page_the_list_and_the_panel_agree(): void
    {
        Queue::fake([StartWithNotice::class]);
        $user = $this->actor();
        $agent = $this->agentActor();
        $chatId = $this->openInbox('Talk', [$user, $agent])->id;
        $stuck = $this->agentTask($agent);
        $mine = $this->userTask($user);
        $theirs = $this->agentTask($agent);

        $this->block($stuck, BlockTaskData::new('Stuck.'));
        $this->moveTo($mine, TaskStatus::Testing);
        $this->moveTo($theirs, TaskStatus::Testing);

        foreach ([$stuck, $mine, $theirs] as $id) {
            $this->domain(ChatApi::class)->dockRecord($chatId, RecordReference::to(Task::class, $id));
        }

        $marks = [$stuck => 'waiting', $mine => 'testing', $theirs => 'checking'];

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('landing.sections.0.title', __('tasks.landing.waiting'))
            ->where('landing.sections.0.count', 2)
            ->has('landing.sections.0.lines', 2));

        $list = collect($this->get('/tasks')->inertiaProps('results.items'))->pluck('iconStatus', 'key');
        $panel = collect($this->get(route('chats.tasks', ['inbox' => $chatId]))->inertiaProps('items.items'))
            ->pluck('iconStatus', 'key');

        $this->assertEquals($marks, $list->all());
        $this->assertEquals($marks, $panel->all());
    }

    public function test_needs_you_shows_nothing_while_no_task_needs_the_user(): void
    {
        $this->actor();
        $this->moveTo($this->agentTask($this->agentActor()), TaskStatus::Testing);

        $sections = collect($this->get('/tasks')->inertiaProps('landing.sections'))->pluck('title');

        $this->assertNotContains(__('tasks.landing.waiting'), $sections->all());
    }

    public function test_the_page_of_a_blocked_task_that_needs_a_user_offers_to_unblock_it(): void
    {
        $this->actor();
        $task = $this->agentTask($this->agentActor());
        $this->block($task, BlockTaskData::new('Stuck.'));

        $this->get("/tasks/{$task}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('reader.notices', 1)
            ->where('reader.notices.0.text', 'Stuck.')
            ->where('reader.notices.0.action.label', __('tasks.actions.unblock')));
    }

    public function test_reading_who_needs_a_user_asks_as_much_for_many_tasks_as_for_one(): void
    {
        $user = $this->actor();
        $this->block($this->userTask($user), BlockTaskData::new('Stuck.'));

        $read = static fn (): int => Task::query()->withUserNeeds()->get()->count();
        $forOne = count($this->questionsOf($read));

        for ($more = 0; $more < 5; $more++) {
            $this->block($this->userTask($user), BlockTaskData::new('Stuck.'));
        }

        $this->assertCount($forOne, $this->questionsOf($read));
    }

    /**
     * @param  list<string>  $ids
     */
    private function assertNeeding(array $ids): void
    {
        $viewer = $this->app->make(TaskUserNeeds::class)->viewerId();
        $needing = Task::query()->needingUser($viewer)->pluck('id')->all();

        $this->assertEqualsCanonicalizing($ids, $needing);
    }

    private function userTask(Actor $user): string
    {
        return $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Mine', holder: $user->actorId())))->id;
    }

    private function agentTask(Actor $agent): string
    {
        $id = $this->anyonesTask();

        $this->dispatch(new AssignTaskCommand($id, AssignTaskData::new($agent->actorId())));

        return $id;
    }

    private function anyonesTask(): string
    {
        $data = CreateTaskData::new(title: 'Fix the socket', holder: TaskReceivers::ANYONE);

        return $this->dispatch(new CreateTaskCommand($data))->id;
    }

    private function block(string $id, BlockTaskData $data): void
    {
        $this->dispatch(new BlockTaskCommand($id, $data));
    }

    private function moveTo(string $id, TaskStatus $status): void
    {
        $this->dispatch(new UpdateTaskCommand($id, UpdateTaskData::new(status: $status)));
    }
}
