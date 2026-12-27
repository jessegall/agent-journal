<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Delegation\DelegationDomain;
use Domain\Delegation\Exceptions\DelegationRefused;
use Domain\Delegation\Tests\Support\DispatchesAgents;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Exceptions\TaskRefused;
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

    public function test_a_task_of_another_starts_no_child(): void
    {
        [$host] = $this->hostWithCheckout();
        $task = $this->taskOf($this->actor(), 'Buy a domain');

        $this->dispatchAs($host, $this->mountedRunOf($host, 'claude'), [
            'profile' => $this->readerProfile(),
            'role' => 'Ada',
            'work' => self::WORK,
            'task' => $task->id,
        ])->assertHasErrors([TaskRefused::heldByAnother((string) $task->number, 'Tester')->messageForAgent()]);

        $this->assertDatabaseCount('agents', 1);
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
     * An open task of the actor.
     */
    private function taskOf(Actor $actor, string $title): TaskResource
    {
        $command = new CreateTaskCommand(CreateTaskData::new(title: $title, brief: 'Do it well.'));

        return $this->asActor($actor, fn (): TaskResource => $this->dispatch($command));
    }
}
