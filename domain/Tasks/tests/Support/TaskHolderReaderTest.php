<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Support\TaskHolderReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CopiesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(TaskHolderReader::class)]
final class TaskHolderReaderTest extends EngineTestCase
{
    use CopiesRecords;
    use CountsDatabaseQueries;
    use SeedsAssignments;

    public function test_the_tasks_below_are_counted_without_reading_the_agents_below_also_when_there_are_hundreds(): void
    {
        $this->actor();
        [$parent, $child] = $this->assignedFamily();
        $grandchild = $this->childOf($child);

        $this->taskOf($parent);
        $this->taskOf($child);
        $this->taskOf($grandchild);
        $this->copyRecord('agents', $child->id, 1, ['actor_id']);

        $ofThree = $this->questionsOf(fn () => $this->assertSame(2, $this->countBelow($parent)));

        $this->copyRecord('agents', $child->id, 597, ['actor_id']);

        $ofHundreds = $this->questionsOf(fn () => $this->assertSame(2, $this->countBelow($parent)));

        // The same words with the same number of places: no id of an agent below passed through the journal.
        $this->assertSame($ofThree, $ofHundreds);
    }

    /**
     * How many tasks the agents below the parent have.
     */
    private function countBelow(Actor $parent): int
    {
        return $this->app->make(TaskHolderReader::class)->tasksBelow($parent->actorId())->count();
    }

    /**
     * Has the actor make a task, which it then has.
     */
    private function taskOf(Actor $actor): void
    {
        $command = new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.'));

        $this->asActor($actor, fn () => $this->dispatch($command));
    }
}
