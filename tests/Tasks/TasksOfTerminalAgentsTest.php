<?php

declare(strict_types=1);

namespace Tests\Tasks;

use App\Engine\Actors\Contracts\Actor;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Domain\Tasks\Commands\ChooseTaskProjects\ChooseTaskProjectsCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\ChooseTaskProjectsData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Enums\TaskPlace;
use Domain\Tasks\Models\Task;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ChooseTaskProjectsCommand::class)]
final class TasksOfTerminalAgentsTest extends EngineTestCase
{
    use SeedsNativeHosts;
    use StartsTerminalChats;

    public function test_an_agent_in_a_terminal_worked_in_the_project_of_its_chat(): void
    {
        Bus::fake();

        $chat = TerminalChat::query()->forRun($this->startedChat()->id)->firstOrFail();
        $task = $this->oldTask($this->current()->actor(), 'Made in a terminal');

        Task::query()->whereKey($task->id)->update(['actor_id' => $chat->agent_actor_id]);

        $this->dispatch(new ChooseTaskProjectsCommand(ChooseTaskProjectsData::new([$task->id])));

        $this->assertSame($chat->project_id, $task->refresh()->project_id->getOrElse(null));
    }

    /**
     * A task from before tasks had a project.
     */
    private function oldTask(Actor $maker, string $title): Task
    {
        $data = CreateTaskData::new(title: $title);
        $made = $this->asActor($maker, fn (): mixed => $this->dispatch(new CreateTaskCommand($data)));

        Task::query()->whereKey($made->id)->update([
            'project_id' => null,
            'place' => TaskPlace::Unknown,
        ]);

        return Task::query()->findOrFail($made->id);
    }
}
