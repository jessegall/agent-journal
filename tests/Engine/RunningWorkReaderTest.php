<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Domains\RunningWorkReader;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\RecordedProgram;
use Domain\Projects\Commands\CreateProjectBackup\CreateProjectBackupCommand;
use Domain\Projects\Jobs\BackUpProjectStorage;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;

#[EngineTest(RunningWorkReader::class)]
final class RunningWorkReaderTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_nothing_runs_in_a_quiet_journal(): void
    {
        $this->assertSame([], $this->app->make(RunningWorkReader::class)->lines());
    }

    public function test_an_agent_in_a_turn_and_the_storage_work_of_a_domain_are_named(): void
    {
        $actor = $this->actor();
        $project = $this->readyProject();

        Bus::fake([BackUpProjectStorage::class]);

        $this->dispatch(new CreateProjectBackupCommand($project->id));

        $this->workInRun($actor, '1');

        $lines = $this->app->make(RunningWorkReader::class)->lines();

        $this->assertCount(2, $lines);

        $this->assertContains(__('projects.running_storage_work.line', [
            'type' => 'backup',
            'number' => $project->number,
        ]), $lines);
    }

    public function test_a_headless_turn_whose_agent_went_offline_is_no_running_work_even_after_a_tool_call(): void
    {
        $this->app->instance(ProgramLauncher::class, new RecordedProgram([]));

        $actor = $this->actor();
        $run = $this->workInRun($actor, '1');

        $this->record($run->id, 'PreToolUse', HookResponse::neutral());
        $this->dispatch(new MarkActorOfflineCommand($actor->getKey()));

        $this->assertSame([], $this->app->make(RunningWorkReader::class)->lines());
    }

    public function test_a_terminal_counts_as_running_work_only_from_a_prompt_until_its_stop_goes_through(): void
    {
        $actor = $this->actor();
        $driver = $this->app->make(AccountProviderRegistry::class)->all()[0]->terminalDriver();

        $command = new CreateDriverRunCommand(
            $actor->getKey(),
            '1',
            DriverRun::hashOf(Str::random()),
            $driver,
            DriverRunType::Terminal,
            workingFolder: None::create(),
        );

        $runId = $this->dispatch($command)->id;
        $reader = $this->app->make(RunningWorkReader::class);

        $this->record($runId, 'SessionStart', HookResponse::neutral());

        $afterStart = $reader->lines();

        $this->record($runId, 'UserPromptSubmit', HookResponse::neutral());

        $inTurn = $reader->lines();

        $this->record($runId, 'Stop', new HookResponse(HookDecision::Deny, new Some('Run the tests first')));

        $afterRefusedStop = $reader->lines();

        $this->record($runId, 'Stop', HookResponse::neutral());

        $this->assertSame([
            0,
            1,
            1,
            0,
        ], [
            count($afterStart),
            count($inTurn),
            count($afterRefusedStop),
            count($reader->lines()),
        ]);
    }

    /**
     * Records a hook call on the run with the answer it got.
     */
    private function record(string $runId, string $event, HookResponse $response): void
    {
        $call = new HookCall($event, [], ToolType::Other, shellCall: None::create(), toolSummary: None::create());

        $this->dispatch(new RecordHookCallCommand($runId, $call, $response));
    }
}
