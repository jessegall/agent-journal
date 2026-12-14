<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Commands\CreateScriptRunRecord\CreateScriptRunRecordCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Enums\ScriptRunEnding;
use Domain\Scripts\Jobs\RunScriptBlock;
use Domain\Scripts\Models\Script;
use Domain\Scripts\ScriptsApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\TasksApi;

#[Tests(CreateScriptRunRecordCommand::class)]
final class CreateScriptRunRecordTest extends EngineTestCase
{
    private const string GREETING = "USE Journal.Tasks.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.User\n\nON TaskCreated\n  SEND \"new task\"\nEND\n";

    public function test_a_new_task_writes_down_a_finished_run_whose_line_is_sent_once_however_often_its_job_runs(): void
    {
        $user = $this->actor();

        $data = CreateScriptData::from(['name' => 'Greeting', 'source' => self::GREETING]);

        $scriptId = $this->domain(ScriptsApi::class)->create($data)->id;

        $this->domain(TasksApi::class)->create(CreateTaskData::from([
            'title' => 'Write docs',
            'brief' => 'All of them',
        ]));

        $run = Script::query()->findOrFail($scriptId)->allRuns()->sole();

        $this->app->call([new RunScriptBlock($scriptId, $run->id), 'handle']);
        $this->app->call([new RunScriptBlock($scriptId, $run->id), 'handle']);

        $this->assertTrue($run->fresh()->ending->is(ScriptRunEnding::Finished));
        $this->assertSame(1, $run->countSteps());
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('notifications', ['recipient' => $user->getKey()]);
    }
}
