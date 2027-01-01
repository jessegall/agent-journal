<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Dto\CoveredBrief;
use Domain\Core\Agents\Support\CoveredBriefReader;
use Domain\Delegation\DelegationDomain;
use Domain\Delegation\Exceptions\DelegationRefused;
use Domain\Delegation\Tests\Support\DispatchesAgents;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\Support\DispatchedTasks;
use Domain\Tasks\TasksDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Proves which tasks a new child can take and what happens while Tasks is off.
 */
#[RequiresOptionalDomain(DelegationDomain::class)]
#[TestSubject(DispatchedTasks::class)]
final class DispatchedTasksTest extends EngineTestCase
{
    use DispatchesAgents;

    public function test_a_child_started_for_a_task_has_it_and_the_same_words_for_another_task_start_another(): void
    {
        [$host] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');
        $first = $this->taskOf($host, 'Fix the socket');
        $second = $this->taskOf($host, 'Write the docs');

        $arguments = [
            'profile' => $this->readerProfile(),
            'role' => 'Ada',
            'work' => self::WORK,
        ];

        $this->dispatchAs($host, $runId, [...$arguments, 'task' => $first->id])->assertHasNoErrors();

        $ada = $this->newestChildIn('7');

        $this->assertDatabaseHas('tasks', [
            'id' => $first->id,
            'holder_actor_id' => $ada->actorId,
        ]);

        $this->assertDatabaseHas('messages', [
            'body' => self::WORK."\n\nThis work is task {$first->number} \"Fix the socket\" (task:{$first->id})."
                .' It is yours: read it with task_overview, start it with tasks_update, log on it and finish it.',
        ]);

        $this->dispatchAs($host, $runId, [...$arguments, 'task' => $first->id])->assertHasNoErrors();

        $this->assertDatabaseCount('agent_assignments', 1);

        $this->dispatchAs($host, $runId, [...$arguments, 'task' => $second->id])->assertHasNoErrors();

        $this->assertDatabaseCount('agent_assignments', 2);
        $this->assertDatabaseMissing('tasks', ['holder_actor_id' => $host->actorId]);
    }

    public function test_the_brief_of_a_dispatched_child_is_about_its_task(): void
    {
        [$host] = $this->hostWithCheckout();
        $task = $this->taskOf($host, 'Fix the socket');

        $this->dispatchAs($host, $this->mountedRunOf($host, 'claude'), [
            'profile' => $this->readerProfile(),
            'role' => 'Ada',
            'work' => self::WORK,
            'task' => $task->id,
        ])->assertHasNoErrors();

        $covered = $this->app->make(CoveredBriefReader::class)->of($this->newestChildIn('7')->actorId);
        $records = array_map(static fn (CoveredBrief $brief): string => $brief->record->toText(), $covered);

        $this->assertSame(["task:{$task->id}"], array_values($records));
    }

    public function test_a_task_of_another_starts_no_child(): void
    {
        [$host] = $this->hostWithCheckout();
        $holder = $this->agentActor();
        $task = $this->taskOf($holder, 'Buy a domain');
        $refusal = TaskRefused::heldByAnother((string) $task->number, $holder->name());

        $this->dispatchAs($host, $this->mountedRunOf($host, 'claude'), [
            'profile' => $this->readerProfile(),
            'role' => 'Ada',
            'work' => self::WORK,
            'task' => $task->id,
        ])->assertHasErrors([$refusal->messageForAgent()]);

        $this->assertDatabaseCount('agent_assignments', 0);
    }

    public function test_a_child_can_take_an_unassigned_open_task(): void
    {
        [$host] = $this->hostWithCheckout();
        $task = $this->taskOf($host, 'Read the release notes', new Some('anyone'));
        $runId = $this->mountedRunOf($host, 'claude');

        $this->dispatchAs($host, $runId, [
            'profile' => $this->readerProfile(),
            'role' => 'Release reader',
            'work' => self::WORK,
            'task' => $task->id,
        ])->assertHasNoErrors();

        $this->assertGivenTo($task, 'Release reader');
    }

    public function test_a_job_that_names_no_task_there_is_stops_none_of_the_others(): void
    {
        [$host] = $this->hostWithCheckout();
        $free = $this->taskOf($host, 'Read the release notes', new Some('anyone'));

        $this->dispatchManyAs($host, $this->mountedRunOf($host, 'claude'), [
            'profile' => $this->readerProfile(),
            'jobs' => [
                ['role' => 'Lost reader', 'work' => self::WORK, 'task' => '999999'],
                ['role' => 'Release reader', 'work' => self::WORK, 'task' => $free->id],
            ],
        ])->assertHasNoErrors()->assertSee('"place":1');

        $this->assertDatabaseCount('agent_assignments', 1);
        $this->assertGivenTo($free, 'Release reader');
    }

    public function test_a_batch_gives_eligible_tasks_and_reports_the_holder_of_the_refused_task(): void
    {
        [$host] = $this->hostWithCheckout();
        $free = $this->taskOf($host, 'Read the release notes', new Some('anyone'));
        $own = $this->taskOf($host, 'Review the tests');
        $holder = $this->agentActor();
        $held = $this->taskOf($holder, 'Buy a domain');
        $runId = $this->mountedRunOf($host, 'claude');
        $refusal = TaskRefused::heldByAnother((string) $held->number, $holder->name());

        $this->dispatchManyAs($host, $runId, [
            'profile' => $this->readerProfile(),
            'jobs' => [
                ['role' => 'Domain reader', 'work' => self::WORK, 'task' => $held->id],
                ['role' => 'Release reader', 'work' => self::WORK, 'task' => $free->id],
                ['role' => 'Test reader', 'work' => self::WORK, 'task' => $own->id],
            ],
        ])->assertHasNoErrors()->assertSee(['"place":1', $refusal->messageForAgent()]);

        $this->assertDatabaseCount('agent_assignments', 2);
        $this->assertGivenTo($free, 'Release reader');
        $this->assertGivenTo($own, 'Test reader');
        $this->assertDatabaseHas('tasks', [
            'id' => $held->id,
            'holder_actor_id' => $holder->actorId(),
        ]);
    }

    public function test_without_tasks_a_child_starts_for_no_task(): void
    {
        [$host] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');
        $task = $this->taskOf($host, 'Fix the socket');

        $arguments = [
            'profile' => $this->readerProfile(),
            'role' => 'Ada',
            'work' => self::WORK,
        ];

        config(['journal.domains' => array_values(array_diff(config('journal.domains'), [TasksDomain::class]))]);

        $this->restartDomains();

        $this->dispatchAs($host, $runId, [...$arguments, 'task' => $task->id])
            ->assertHasErrors([DelegationRefused::noTasks()->getMessage()]);

        $this->assertDatabaseCount('agents', 1);

        $this->dispatchAs($host, $runId, $arguments)->assertHasNoErrors();

        $this->assertDatabaseCount('agents', 2);
    }

    /**
     * An open task made by the actor, for the named holder or the actor itself.
     *
     * @param  Actor  $actor
     * @param  string  $title
     * @param  Option<string>  $holder
     * @return TaskResource
     */
    private function taskOf(Actor $actor, string $title, Option $holder = new None()): TaskResource
    {
        $data = CreateTaskData::new(title: $title, brief: 'Do it well.', holder: $holder);
        $command = new CreateTaskCommand($data);

        return $this->asActor($actor, fn (): TaskResource => $this->dispatch($command));
    }

    /**
     * The task is held by the agent started for the named role.
     */
    private function assertGivenTo(TaskResource $task, string $role): void
    {
        $stored = Task::findById($task->id)->get();

        $this->assertDatabaseHas('agents', [
            'actor_id' => $stored->holder_actor_id->get(),
            'role' => $role,
        ]);
    }
}
