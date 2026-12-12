<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Codex\Model;
use App\Drivers\Codex\TerminalDriver;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\ProjectsApi;
use Domain\Terminals\Commands\CreateTerminalSession\CreateTerminalSessionCommand;

#[Tests(CreateTerminalSessionCommand::class)]
final class CreateTerminalSessionTest extends EngineTestCase
{
    private const string TOKEN = 'a-terminal-token';

    private const string LOCAL_ACCOUNT = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    public function test_the_terminal_gets_an_agent_and_a_run_that_works_in_the_project(): void
    {
        $owner = $this->actor();

        $project = $this->domain(ProjectsApi::class)->create(CreateProjectData::from([
            'name' => 'Journal',
            'folder' => '/projects/journal',
        ]));

        $data = CreateAgentData::from([
            'name' => 'Grace',
            'driver' => TerminalDriver::class,
            'model' => 'gpt-6-luna',
            'effort' => 'low',
        ]);

        $tokenHash = DriverRun::hashOf(self::TOKEN);
        $command = new CreateTerminalSessionCommand($project->id, $data, $tokenHash, new CodexAccountProvider(), self::LOCAL_ACCOUNT);

        $run = $this->dispatch($command);

        $created = $this->domain(AgentsApi::class)->forActor($this->domain(ActorsApi::class)->findOrFail($run->actorId))->get();
        $this->assertSame("project:{$project->id}", $run->subject);
        $this->assertDatabaseHas('driver_runs', ['id' => $run->id, 'working_folder' => $project->folder]);

        $this->assertSame([
            'Grace',
            TerminalDriver::class,
            Model::Luna,
        ], [
            $created->name,
            $created->driver,
            $created->model,
        ]);

        $this->assertSame(self::LOCAL_ACCOUNT, $created->account_id);

        $this->assertDatabaseHas('accounts', [
            'id' => self::LOCAL_ACCOUNT,
            'actor_id' => $owner->getKey(),
            'provider' => 'codex',
        ]);
    }
}
