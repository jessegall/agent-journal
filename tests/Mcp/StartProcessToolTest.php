<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Events\ProcessCreated;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use App\Mcp\JournalServer;
use App\Mcp\Tools\StartProcessTool;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\FindsShellSegments;

#[TestSubject(StartProcessTool::class)]
final class StartProcessToolTest extends AgentContainerTestCase
{
    use FindsShellSegments;

    private const string COMMAND = 'npm test';

    public function test_an_agent_starts_a_process_it_can_wait_for(): void
    {
        $actorId = $this->workingAgent();

        $this->recordEvents();

        $result = JournalServer::tool(StartProcessTool::class, [
            'name' => 'tests',
            'command' => self::COMMAND,
            'type' => 'test',
            'memoryMegabytes' => 2048,
        ])->assertHasNoErrors();

        $process = Process::query()->runningInBackground()->forActor($actorId)->firstOrFail();
        $number = $process->number->get();

        $result->assertSee('"number":'.$number)->assertSee('"status":"starting"');
        $this->assertSame(ProcessStatus::Running, $process->status);
        $this->assertSame(2048, $process->memory_megabytes->get());
        $this->assertContains($process->id, $this->lastExec()->command);
        $this->assertSame($process->id, $this->runningSegmentOf($actorId, self::COMMAND)->get()->id);

        $this->assertRaised(
            ProcessCreated::class,
            fn (ProcessCreated $created): bool => $created->processId === $process->id,
        );
    }

    public function test_a_process_keeps_its_type_and_one_without_a_type_is_refused_with_what_to_add(): void
    {
        $actorId = $this->workingAgent();

        $choices = implode(', ', array_column(ProcessType::cases(), 'value'));

        JournalServer::tool(StartProcessTool::class, ['name' => 'a', 'command' => self::COMMAND, 'type' => 'test'])
            ->assertHasNoErrors();
        JournalServer::tool(StartProcessTool::class, ['name' => 'b', 'command' => self::COMMAND])
            ->assertHasErrors([__('core.mcp.missing_arguments', ['names' => "type ({$choices})"])]);

        $types = Process::query()->runningInBackground()->forActor($actorId)->pluck('type', 'name');

        $this->assertSame(['a' => ProcessType::Test], $types->all());
    }

    public function test_a_process_its_agent_calls_short_does_not_wait_for_the_long_ones(): void
    {
        $actorId = $this->workingAgent();

        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        foreach (['long' => [], 'next' => [], 'short' => ['isShort' => true]] as $name => $arguments) {
            JournalServer::tool(StartProcessTool::class, [
                ...$arguments,
                'name' => $name,
                'command' => self::COMMAND,
                'type' => 'test',
            ])->assertHasNoErrors();
        }

        $running = Process::query()->runningInBackground()->forActor($actorId)->oldest('id')->get();
        $names = $running->map(static fn (Process $process): string => $process->name->get());

        $this->assertSame(['long', 'short'], $names->all());
    }

    public function test_a_command_that_pipes_or_redirects_its_output_is_refused_and_a_plain_one_is_not(): void
    {
        $actorId = $this->workingAgent();

        foreach (['phpunit | tail -5', 'phpunit > /tmp/out.log', 'phpunit 2>&1', 'phpunit | tee out.log'] as $command) {
            JournalServer::tool(StartProcessTool::class, ['name' => 'tests', 'command' => $command, 'type' => 'test'])
                ->assertHasErrors();
        }

        JournalServer::tool(StartProcessTool::class, ['name' => 'tests', 'command' => "echo 'a | b > c'", 'type' => 'command'])
            ->assertHasNoErrors();

        $this->assertSame(1, Process::query()->runningInBackground()->forActor($actorId)->count());
    }

    public function test_an_agent_that_runs_nothing_starts_no_process(): void
    {
        $this->workingAgent();

        $this->dispatch(new EndDriverRunCommand(DriverRun::query()->firstOrFail()->id));

        try {
            $this->startProcess();

            $this->fail();
        } catch (ProcessRefused $refused) {
            $this->assertSame(ProcessRefused::noActiveRun()->refusal, $refused->refusal);
        }
    }

    public function test_an_agent_without_a_container_starts_no_process(): void
    {
        $actorId = $this->workingAgent();

        $this->docker->removeContainer('container-1');

        try {
            $this->startProcess();

            $this->fail();
        } catch (ProcessRefused $refused) {
            $reason = __('core.engine.shell.process_refused.no_container');

            $this->assertSame(ProcessRefused::notReady($reason)->refusal, $refused->refusal);
        }

        $this->assertSame(0, Process::query()->forActor($actorId)->count());
    }

    public function test_a_process_whose_container_is_gone_when_it_starts_ends_with_the_shells_not_started_code(): void
    {
        $actorId = $this->workingAgent();
        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('refusalFor')->andReturn(None::create());
        $launcher->shouldReceive('outputOf')->andReturn(None::create());
        $launcher->shouldReceive('start')->andReturnFalse();

        $this->startProcess();

        $process = Process::query()->forActor($actorId)->firstOrFail();

        $this->assertSame(ProcessStatus::Finished, $process->status);
        $this->assertSame(127, $process->exit_code->get());
    }

    public function test_a_terminal_agents_process_goes_to_the_waiter_beside_its_chat_and_ends_with_what_it_reported(): void
    {
        $actorId = $this->actor()->actorId();
        $token = 'token-of-the-terminal-run';

        $command = new CreateDriverRunCommand(
            $actorId,
            'chat',
            DriverRun::hashOf($token),
            TerminalDriver::class,
            workingFolder: None::create(),
        );

        $runId = $this->dispatch($command)->id;

        $this->app->make(CurrentRun::class)->enter(DriverRun::query()->whereKey($runId)->firstOrFail()->asResource());

        JournalServer::tool(StartProcessTool::class, [
            'name' => 'tests',
            'command' => self::COMMAND,
            'type' => 'test',
        ])->assertHasNoErrors();

        $process = Process::query()->runningInBackground()->forActor($actorId)->firstOrFail();
        $work = $this->withToken($token)->post(route('terminals.processes'))->assertOk();
        $key = $work->json('starts.0.key');

        $this->assertSame($process->id, $work->json('starts.0.process'));
        $this->assertSame(self::COMMAND, $work->json('starts.0.command'));

        $this->withToken($token)->post(route('terminals.processes'))->assertNoContent();

        $this->reportOutput($process->id, 'another-key')->assertUnauthorized();
        $this->reportOutput($process->id, $key)->assertNoContent();

        $this->withToken($key)
            ->postJson(route('shell-segments', ['segment' => $process->id]), [
                'signal' => 'stopped',
                'exitCode' => 0,
            ])
            ->assertNoContent();

        $finished = $process->fresh();

        $this->assertSame(ProcessStatus::Finished, $finished->status);
        $this->assertSame('printed', $finished->output->get());
    }

    /**
     * Reports that the process printed a line, as the waiter does with the key it was given.
     *
     * @param  string  $processId
     * @param  string  $key
     * @return TestResponse<Response>
     */
    private function reportOutput(string $processId, string $key): TestResponse
    {
        $address = route('shell-segments.output', ['segment' => $processId]);

        return $this->call('POST', $address, server: ['HTTP_AUTHORIZATION' => "Bearer {$key}"], content: 'printed');
    }
}
