<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Commands\RunScriptStep\RunScriptStepCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Jobs\RunScriptBlock;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptRunRecord;
use Domain\Scripts\ScriptsApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\TasksApi;
use Illuminate\Support\Facades\Queue;

#[Tests(RunScriptStepCommand::class)]
final class RunScriptStepTest extends EngineTestCase
{
    private const string FIVE_LINES = "USE Journal.Tasks.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.User\n\nON TaskCreated\n  SEND \"one\"\n  SEND \"two\"\n  SEND \"three\"\n  SEND \"four\"\n  SEND \"five\"\nEND\n";

    private const string COUNTER = "USE Journal.Tasks.Events\n\nGLOBAL SCOPE Journal.Actors.Scope.User\n\nGLOBAL STORE tasks = 0\n\nON TaskCreated\n  SEND \"counting\"\n  SET tasks = tasks + 1\nEND\n";

    private const array LINES = [
        'one',
        'two',
        'three',
        'four',
        'five',
    ];

    public function test_a_run_stopped_between_its_third_and_fourth_step_takes_the_last_two_once(): void
    {
        Queue::fake([RunScriptBlock::class]);

        $user = $this->actor();
        $scriptId = $this->scriptOf(self::FIVE_LINES);

        $this->createTask();

        $run = $this->runsOf($scriptId)[0];
        $job = new RunScriptBlock($scriptId, $run->id);

        $this->runJob($job, 3);
        $this->runJob($job, 2);
        $this->runJob($job, 3);

        $this->assertSame(5, $this->runsOf($scriptId)[0]->countSteps());

        foreach (self::LINES as $line) {
            $this->assertDatabaseCount('notifications', 5);
            $this->assertDatabaseHas('notifications', ['recipient' => $user->getKey(), 'text' => $line]);
        }
    }

    public function test_two_runs_on_one_global_store_both_count(): void
    {
        Queue::fake([RunScriptBlock::class]);

        $this->actor();
        $this->actor();

        $scriptId = $this->scriptOf(self::COUNTER);

        $this->createTask();

        $jobs = array_map(
            static fn (ScriptRunRecord $run): RunScriptBlock => new RunScriptBlock($scriptId, $run->id),
            $this->runsOf($scriptId),
        );

        $this->runJob($jobs[0], 1);
        $this->runJob($jobs[1], 1);
        $this->runJob($jobs[0], 2);
        $this->runJob($jobs[1], 2);

        $this->assertDatabaseHas('script_store_values', ['name' => 'tasks', 'value->value' => 2]);
    }

    /**
     * A script saved with the source.
     */
    private function scriptOf(string $source): string
    {
        $data = CreateScriptData::from(['name' => 'Runs', 'source' => $source]);

        return $this->domain(ScriptsApi::class)->create($data)->id;
    }

    /**
     * A new task, which starts a run of each block that waits for it.
     */
    private function createTask(): void
    {
        $data = CreateTaskData::from(['title' => 'Write docs', 'brief' => 'All of them']);

        $this->domain(TasksApi::class)->create($data);
    }

    /**
     * The runs of the script, oldest first.
     *
     * @return list<ScriptRunRecord>
     */
    private function runsOf(string $scriptId): array
    {
        return Script::query()->findOrFail($scriptId)->allRuns()->sortBy('created_at')->values()->all();
    }

    /**
     * Runs the job as often as it is asked, as the queue would after each step.
     */
    private function runJob(RunScriptBlock $job, int $times): void
    {
        foreach (range(1, $times) as $time) {
            $this->app->call([$job, 'handle']);
        }
    }
}
