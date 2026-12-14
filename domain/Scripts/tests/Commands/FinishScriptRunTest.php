<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Commands\FinishScriptRun\FinishScriptRunCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\ScriptsApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\TasksApi;

#[Tests(FinishScriptRunCommand::class)]
final class FinishScriptRunTest extends EngineTestCase
{
    private const string NEVER = "USE Journal.Tasks.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.User\n\nON TaskCreated\n  REQUIRE event.title IS \"Something else\"\n  SEND \"never\"\nEND\n";

    public function test_a_run_that_took_no_step_leaves_nothing_behind(): void
    {
        $this->actor();

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Never', 'source' => self::NEVER]));

        $this->domain(TasksApi::class)->create(CreateTaskData::from([
            'title' => 'Write docs',
            'brief' => 'All of them',
        ]));

        $this->assertDatabaseCount('script_runs', 0);
        $this->assertDatabaseCount('notifications', 0);
    }
}
