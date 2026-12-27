<?php

declare(strict_types=1);

namespace Tests\Tasks;

use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Domain\Tasks\Commands\ChooseTaskProjects\ChooseTaskProjectsCommand;
use Domain\Tasks\Data\ChooseTaskProjectsData;
use Domain\Tasks\Tests\Support\SeedsOldTasks;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChooseTaskProjectsCommand::class)]
final class TasksOfTerminalAgentsTest extends EngineTestCase
{
    use SeedsNativeHosts;
    use SeedsOldTasks;
    use StartsTerminalChats;

    public function test_an_agent_in_a_terminal_worked_in_the_project_of_its_chat(): void
    {
        Bus::fake();

        $chat = TerminalChat::query()->forRun($this->startedChat()->id)->firstOrFail();
        $agent = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($chat->agent_actor_id))->sole();
        $task = $this->oldTask($agent, 'Made in a terminal');

        $this->dispatch(new ChooseTaskProjectsCommand(ChooseTaskProjectsData::new([$task->id])));

        $this->assertSame($chat->project_id, $task->refresh()->project_id->getOrElse(null));
    }
}
