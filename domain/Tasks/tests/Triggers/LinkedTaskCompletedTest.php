<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Triggers;

use App\Engine\Actors\Dto\ActorOrigin;
use App\Engine\Bus\CauseChain;
use App\Engine\Bus\Data\ChainData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Commands\DeleteLink\DeleteLinkCommand;
use App\Engine\Records\RecordReference;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Data\EventTriggerData;
use Domain\Automation\Jobs\PerformAutomationRun;
use Domain\Automation\Jobs\StartEventAutomations;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Tests\Support\AutomatesChats;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\Tests\Support\SeedsOutsiders;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Triggers\LinkedTaskCompleted;
use Illuminate\Support\Facades\Bus;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Engine\Fixtures\KnownOrigins;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[CoversClass(LinkedTaskCompleted::class)]
#[TestSubject(LinkedTaskCompleted::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[RequiresOptionalDomain(AutomationDomain::class)]
final class LinkedTaskCompletedTest extends EngineTestCase
{
    use AutomatesChats;
    use SeedsInbox;
    use SeedsOutsiders;

    public function test_completion_reaches_each_linked_chat_once_and_can_happen_again_after_reopening(): void
    {
        Bus::fake([StartEventAutomations::class]);

        $actor = $this->actor();
        $first = $this->inboxWith($actor, $this->newActor());
        $second = $this->inboxWith($actor, $this->newActor());
        $unrelated = $this->inboxWith($actor, $this->newActor());
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new('Finish work')));
        $subject = RecordReference::to(Task::class, $task->id);

        foreach ([$first, $second] as $chat) {
            $place = RecordReference::to(Inbox::class, $chat->id);

            $this->dispatch(new CreateLinkCommand($subject->toText(), $place->toText()));
        }

        $trigger = new EventTriggerData('tasks.completed');

        $this->sayingOn($trigger, 'First', $first->id);
        $this->sayingOn($trigger, 'Second', $second->id);
        $this->sayingOn($trigger, 'Unrelated', $unrelated->id);

        $this->changeStatus($task->id, TaskStatus::Cancelled);
        $this->changeStatus($task->id, TaskStatus::Open);
        $this->changeStatus($task->id, TaskStatus::Completed);

        foreach (Bus::dispatched(StartEventAutomations::class) as $job) {
            $this->app->call([$job, 'handle']);
            $this->app->call([$job, 'handle']);
        }

        $this->assertDatabaseCount('automation_runs', 2);
        $this->assertSame(1, AutomationRun::query()->pluck('occurrence')->unique()->count());

        foreach (AutomationRun::query()->get() as $run) {
            $this->assertSame('succeeded', $run->status->value, $run->reason->getOrElse(''));
        }

        $this->changeStatus($task->id, TaskStatus::Open);
        $this->changeStatus($task->id, TaskStatus::Completed);

        $job = Bus::dispatched(StartEventAutomations::class)->last();

        $this->app->call([$job, 'handle']);

        $this->assertDatabaseCount('automation_runs', 4);
        $this->assertSame(2, AutomationRun::query()->pluck('occurrence')->unique()->count());
    }

    public function test_completion_in_its_own_chain_stops_the_rule(): void
    {
        $chat = $this->inboxWith($this->actor(), $this->newActor());
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new('Finish work')));
        $subject = RecordReference::to(Task::class, $task->id);
        $place = RecordReference::to(Inbox::class, $chat->id);

        $this->dispatch(new CreateLinkCommand($subject->toText(), $place->toText()));

        $trigger = new EventTriggerData('tasks.completed');
        $rule = $this->sayingOn($trigger, 'Finished', $chat->id);
        $step = RecordReference::to(Automation::class, $rule->id);
        $cause = ChainData::startedBy('a run', $step->toText());

        $this->app->make(CauseChain::class)
            ->during($cause, fn () => $this->changeStatus($task->id, TaskStatus::Completed));

        $this->assertSame('stopped', AutomationRun::query()->sole()->status->value);
    }

    public function test_a_completion_by_someone_of_another_journal_starts_nothing(): void
    {
        $actor = $this->actor();
        $chat = $this->inboxWith($actor, $this->newActor());
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new('Finish work')));
        $subject = RecordReference::to(Task::class, $task->id);
        $place = RecordReference::to(Inbox::class, $chat->id);

        $this->dispatch(new CreateLinkCommand($subject->toText(), $place->toText()));

        $this->sayingOn(new EventTriggerData('tasks.completed'), 'Finished', $chat->id);

        KnownOrigins::$origins[$actor->actorId()] = new ActorOrigin('Journal of Ada', false);

        $this->changeStatus($task->id, TaskStatus::Completed);

        $this->assertDatabaseCount('automation_runs', 0);
    }

    public function test_removing_the_link_after_admission_cancels_the_action(): void
    {
        Bus::fake([PerformAutomationRun::class]);

        $chat = $this->inboxWith($this->actor(), $this->newActor());
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new('Finish work')));
        $subject = RecordReference::to(Task::class, $task->id);
        $place = RecordReference::to(Inbox::class, $chat->id);
        $link = $this->dispatch(new CreateLinkCommand($subject->toText(), $place->toText()));
        $trigger = new EventTriggerData('tasks.completed');

        $this->sayingOn($trigger, 'Finished', $chat->id);

        $this->changeStatus($task->id, TaskStatus::Completed);

        $run = AutomationRun::query()->sole();

        $this->dispatch(new DeleteLinkCommand($link->id));

        $this->app->call([new PerformAutomationRun($run->id), 'handle']);

        $this->assertSame('cancelled', $run->refresh()->status->value);
        $this->assertTrue($run->receipt->isEmpty());
    }

    /**
     * Changes the task through the normal command.
     */
    private function changeStatus(string $id, TaskStatus $status): void
    {
        $data = UpdateTaskData::fromTaskStatus($status);

        $this->dispatch(new UpdateTaskCommand($id, $data));
    }
}
