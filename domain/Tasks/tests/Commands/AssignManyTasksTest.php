<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Tasks\Commands\AssignManyTasks\AssignManyTasksCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(AssignManyTasksCommand::class)]
final class AssignManyTasksTest extends EngineTestCase
{
    use SeedsAssignments;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([StartWithNotice::class]);
    }

    public function test_an_agent_gets_several_tasks_nobody_has_and_is_told_once_the_first_to_do_at_the_front(): void
    {
        $user = $this->actor();
        $giver = $this->agentActor();
        $receiver = $this->agentOn($giver->accountId);
        $later = $this->taskFor('anyone', 10);
        $sooner = $this->taskFor('anyone', 40);

        $this->openInbox('Work', $user, $receiver);

        $given = $this->giveAll($giver, $receiver, $later, $sooner);

        $this->assertCount(2, $given);
        $this->assertTrue($later->refresh()->isHeldBy($receiver));
        $this->assertTrue($sooner->refresh()->isHeldBy($receiver));

        Queue::assertPushedTimes(StartWithNotice::class, 1);

        $heard = $this->toolRequestOf($receiver)->context->getOrElse('');

        $this->assertStringContainsString("{$giver->name} gave you 2 tasks", $heard);
        $this->assertGreaterThan(
            strpos($heard, "task {$sooner->number}"),
            strpos($heard, "task {$later->number}"),
        );
    }

    public function test_none_is_given_when_one_of_them_belongs_to_another_agent(): void
    {
        $this->actor();

        $giver = $this->agentActor();
        $receiver = $this->agentOn($giver->accountId);
        $stranger = $this->agentOn($giver->accountId);
        $free = $this->taskFor('anyone', 20);
        $taken = $this->taskFor($stranger->id, 20);

        $this->assertThrows(fn () => $this->giveAll($giver, $receiver, $free, $taken), TaskRefused::class);

        $this->assertSame(TaskHolding::Anyone, $free->refresh()->holding);
        $this->assertTrue($taken->refresh()->isHeldBy($stranger));
    }

    public function test_a_task_that_is_with_the_agent_already_stays_as_it_is(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $held = $this->taskFor($agent->id, 20);
        $free = $this->taskFor('anyone', 20);
        $revision = $held->holder_revision;

        $this->giveAll($user, $agent, $held, $free);

        $this->assertSame($revision, $held->refresh()->holder_revision);
        $this->assertTrue($free->refresh()->isHeldBy($agent));
    }

    /**
     * Gives the tasks to the agent, as the actor.
     *
     * @param  Actor  $giver
     * @param  Actor  $receiver
     * @param  Task  ...$tasks
     * @return list<string> what the giver gets back of each
     */
    private function giveAll(Actor $giver, Actor $receiver, Task ...$tasks): array
    {
        $taskIds = array_map(static fn (Task $task): string => $task->id, array_values($tasks));
        $command = new AssignManyTasksCommand($taskIds, AssignTaskData::new($receiver->actorId()));

        return $this->asActor($giver, fn (): array => $this->dispatch($command)->tasks);
    }

    /**
     * An open task for who is named.
     */
    private function taskFor(string $holder, int $priority): Task
    {
        $data = CreateTaskData::new(title: 'Fix the socket', holder: $holder, priority: $priority);

        return Task::query()->findOrFail($this->dispatch(new CreateTaskCommand($data))->id);
    }
}
