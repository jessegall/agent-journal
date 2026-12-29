<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Contracts\TerminalProcessQueue;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Commands\UpdateProcess\UpdateProcessCommand;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Data\UpdateProcessData;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Events\ProcessCreated;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use App\Engine\Shell\Resources\ProcessResource;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Queue;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\MovesCommandsToBackground;

#[TestSubject(CreateBackgroundProcessCommand::class)]
final class CreateBackgroundProcessTest extends AgentContainerTestCase
{
    use CountsDatabaseQueries;
    use MovesCommandsToBackground;
    use SeedsAccounts;

    private const string COMMAND = 'npm test';

    public function test_the_agent_gets_a_running_process_for_its_command(): void
    {
        $actorId = $this->workingAgent();

        $this->recordEvents();

        $started = $this->startProcess(self::COMMAND);

        $process = Process::query()->findOrFail($started->id);

        $this->assertSame([$actorId, self::COMMAND, ProcessStatus::Running], [
            $process->actor_id,
            $process->command,
            $process->status,
        ]);

        $this->assertRaised(
            ProcessCreated::class,
            static fn (ProcessCreated $created): bool => $created->processId === $started->id,
        );
    }

    public function test_a_process_belongs_to_the_run_that_requested_it_and_not_to_a_newer_one(): void
    {
        $actorId = $this->workingAgent();
        $askingRun = DriverRun::query()->issuedToken('run-token')->firstOrFail();

        $this->dispatch(new CreateDriverRunCommand($actorId, 'newer', DriverRun::hashOf('newer-token'), StreamJsonDriver::class, workingFolder: None::create()));

        $started = $this->startProcess();

        $this->assertSame($askingRun->id, Process::query()->findOrFail($started->id)->run_id->get());
    }

    public function test_one_shared_slot_preserves_waiting_order_after_the_queue_sequence_is_added(): void
    {
        Queue::fake([DeliverNotice::class]);

        $this->workingAgent();

        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        $first = $this->startProcess();
        $second = $this->startTerminalProcess('second');

        $path = base_path('app/Engine/Shell/migrations/2027_01_08_160300_create_process_queue_order_sequence.php');
        $migration = require $path;

        $migration->down();

        $migration->up();

        $third = $this->startTerminalProcess('third');

        $terminalWork = $this->domain(TerminalProcessQueue::class);

        $this->assertSame(ProcessStatus::Running, $first->status);
        $this->assertSame(ProcessStatus::Queued, $second->status);
        $this->assertSame(ProcessStatus::Queued, $third->status);
        $this->assertSame(1, $this->seen($second->id)->queuePosition);
        $this->assertSame(2, $this->seen($third->id)->queuePosition);
        $this->assertTrue($terminalWork->take($second->runId->get(), [], [])->isEmpty());
        $this->assertTrue($terminalWork->take($third->runId->get(), [], [])->isEmpty());

        $this->travelTo(now()->addMinutes(5)->startOfSecond());
        $this->dispatch(new FinishProcessCommand($first->id, FinishProcessData::new(0, 'passed')));

        $running = $this->seen($second->id);

        $this->assertSame(ProcessStatus::Running, $running->process->status);
        $this->assertTrue($running->process->startedAt->isEmpty());
        $this->assertSame($second->id, $terminalWork->take($second->runId->get(), [], [])->starts[0]->process);
        $this->assertSame(1, $this->seen($third->id)->queuePosition);
        $this->assertTrue($terminalWork->take($third->runId->get(), [], [])->isEmpty());

        $this->travel(10)->seconds();

        $signal = RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, now()->getTimestamp());

        $this->dispatch(new RecordShellSegmentSignalCommand($second->id, $signal));
        $this->travel(1)->minute();
        $this->dispatch(new RecordShellSegmentSignalCommand($second->id, $signal));

        $this->assertSame(60_000, $this->seen($second->id)->elapsedMs(now()));

        $this->dispatch(new StopProcessCommand($second->id));

        $this->assertSame(ProcessStatus::Queued, $this->seen($third->id)->process->status);

        $this->dispatch(new FinishProcessCommand($second->id, FinishProcessData::new(143, '')));

        $this->assertSame(ProcessStatus::Running, $this->seen($third->id)->process->status);
        $this->assertSame($third->id, $terminalWork->take($third->runId->get(), [], [])->starts[0]->process);
    }

    public function test_a_command_its_driver_moved_to_the_background_takes_no_place_in_the_line(): void
    {
        $this->workingAgent();

        $runId = DriverRun::query()->sole()->id;

        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        $moved = $this->moveCommandToBackground($runId);
        $waiting = $this->startProcess();

        $this->assertTrue($moved->name->isDefined());
        $this->assertSame(ProcessStatus::Running, $moved->status);
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($waiting->id)->status);
    }

    public function test_a_server_starts_with_a_full_line_and_leaves_its_places_to_the_others(): void
    {
        $this->workingAgent();

        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        $data = CreateBackgroundProcessData::new('preview', 'npm run dev', ProcessType::Server);

        $early = $this->dispatch(new CreateBackgroundProcessCommand($data));
        $test = $this->startProcess();
        $late = $this->dispatch(new CreateBackgroundProcessCommand($data));

        foreach ([$early, $test, $late] as $process) {
            $this->assertSame(ProcessStatus::Running, $process->status);
        }
    }

    public function test_a_server_reads_nothing_of_the_line_as_it_starts(): void
    {
        $this->workingAgent();

        $queries = $this->queriesOn('processes', fn (): ProcessResource => $this->dispatch(
            new CreateBackgroundProcessCommand(CreateBackgroundProcessData::new('server', 'npm run dev', ProcessType::Server)),
        ));

        $this->assertSame([], preg_grep('/distinct "execution_host"|"queue_order" >|"type" in/', $queries));
    }

    public function test_a_process_that_becomes_a_server_gives_its_place_to_the_next_one(): void
    {
        $this->workingAgent();

        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        $first = $this->startProcess();
        $waiting = $this->startProcess();

        $this->assertSame(ProcessStatus::Queued, $waiting->status);

        $this->dispatch(new UpdateProcessCommand($first->id, UpdateProcessData::new(ProcessType::Server)));

        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($waiting->id)->status);
    }

    /**
     * The process as it stands now.
     */
    private function seen(string $processId): ProcessObservation
    {
        $process = Process::query()->withOutputEnd()->findOrFail($processId);

        return $this->domain(ProcessReader::class)->observationOf($process);
    }

    /**
     * Starts a process from a separate agent's terminal run.
     */
    private function startTerminalProcess(string $token): ProcessResource
    {
        $agent = $this->agentActor();

        $run = $this->dispatch(new CreateDriverRunCommand(
            $agent->actorId(),
            'chat',
            DriverRun::hashOf($token),
            TerminalDriver::class,
            workingFolder: None::create(),
        ));

        $this->domain(CurrentRun::class)->enter($run);

        return $this->asActor($agent, $this->startProcess(...));
    }

    public function test_a_start_that_is_tried_again_stays_one_start_with_the_same_key(): void
    {
        $process = $this->startTerminalProcess('first');
        $terminalWork = $this->domain(TerminalProcessQueue::class);

        $this->app->call(new StartProcess($process->id)->handle(...));

        $starts = $terminalWork->take($process->runId->get(), [], [])->starts;

        $this->assertCount(1, $starts);
        $this->assertTrue($this->domain(ShellSegmentCache::class)->acceptsToken($process->id, $starts[0]->key));
        $this->assertSame(1, Process::query()->count());
    }

    public function test_an_agent_whose_run_is_stopping_gets_no_process(): void
    {
        $this->workingAgent();
        $this->dispatch(new StopDriverRunCommand(DriverRun::query()->firstOrFail()->id));

        $this->expectException(ProcessRefused::class);

        $this->startProcess();
    }

    public function test_an_agent_with_no_running_turn_gets_no_process(): void
    {
        $this->workingAgent();
        $this->dispatch(new EndDriverRunCommand(DriverRun::query()->firstOrFail()->id));

        $this->expectException(ProcessRefused::class);

        $this->startProcess();
    }
}
