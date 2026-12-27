<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\GiveTaskToAgent\GiveTaskToAgentCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GiveTaskToAgentCommand::class)]
final class GiveTaskToAgentTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_an_agent_gives_its_task_to_a_child_and_none_of_another_agent(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->actor();

        [$parent, $child] = $this->assignedFamily();
        $own = $this->newTask('Fix the socket', $parent->id);
        $foreign = $this->newTask('Fix the plug', $this->agentActor()->id);

        $this->asActor($parent, fn () => $this->dispatch(new GiveTaskToAgentCommand($own, $child->actorId)));

        $this->assertTrue(Task::query()->findOrFail($own)->isHeldBy($child));

        $this->assertThrows(
            fn () => $this->asActor(
                $parent,
                fn () => $this->dispatch(new GiveTaskToAgentCommand($foreign, $child->actorId)),
            ),
            DomainRefusal::class,
        );
    }

    /**
     * The id of a new task of who acts now, for the holder.
     */
    private function newTask(string $title, string $holder): string
    {
        $data = CreateTaskData::new(title: $title, holder: $holder);

        return $this->dispatch(new CreateTaskCommand($data))->id;
    }
}
