<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Engine\Actors\KeyedActor;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Agents\AgentsStore;
use Domain\Agents\Data\CreateAgentData;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\ProjectsStore;
use Domain\Terminals\Commands\CreateTerminalSession\CreateTerminalSessionCommand;

#[Tests(CreateTerminalSessionCommand::class)]
final class CreateTerminalSessionTest extends EngineTestCase
{
    private const string TOKEN = 'a-terminal-token';

    public function test_the_terminal_gets_an_agent_and_a_run_that_works_in_the_project(): void
    {
        $owner = $this->actor();
        $project = $this->domain(ProjectsStore::class)->create($owner, new CreateProjectData('Journal', '/projects/journal'));
        $agent = new CreateAgentData('Grace', 'codex.terminal', 'gpt-5.5');
        $command = new CreateTerminalSessionCommand($owner->getKey(), $project->id, $agent, DriverRun::hashOf(self::TOKEN));

        $run = $this->dispatch($command);

        $created = $this->domain(AgentsStore::class)->forActor(new KeyedActor($run->actorId))->get();
        $this->assertSame("project:{$project->id}", $run->subject);
        $this->assertSame(['Grace', 'codex.terminal', 'gpt-5.5'], [$created->name, $created->driver, $created->model]);
    }
}
