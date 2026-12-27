<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ExecStart;
use App\Engine\Drivers\AgentContainer;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\DriverProcessOptions;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Resources\ProcessResource;
use Illuminate\Support\Facades\File;
use Override;
use Tests\Support\EngineTestCase;

/**
 * A test of what runs in an agent's container, against the Docker mock and shared folders under the test storage.
 */
abstract class AgentContainerTestCase extends EngineTestCase
{
    protected SeenDocker $docker;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $root = storage_path('framework/testing/driver-stdio-'.uniqid());

        config(['journal.accounts.driver_stdio_root' => $root]);

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($root));

        $this->docker = new SeenDocker();

        $this->app->instance(DockerService::class, $this->docker);
        $this->app->instance(LockedFileSource::class, new SeenFileSource());
    }

    /**
     * Signs in an agent whose turn runs in its container, behind what follows as a request of its driver, and gives
     * the agent's id.
     *
     * @param  Option<string>  $executionHost
     */
    protected function workingAgent(Option $executionHost = new None()): string
    {
        $actorId = $this->actor()->actorId();

        $runId = $this->dispatch(
            new CreateDriverRunCommand(
                $actorId,
                'chat',
                DriverRun::hashOf($executionHost->getOrElse('run-token')),
                StreamJsonDriver::class,
                workingFolder: None::create(),
                executionHost: $executionHost,
            ),
        )->id;

        $this->app->make(CurrentRun::class)->enter(DriverRun::query()->whereKey($runId)->sole()->asResource());

        $this->startContainerOf($actorId);

        return $actorId;
    }

    /**
     * Starts a turn of the agent's driver, which makes its container when it has none.
     */
    protected function startContainerOf(string $actorId): void
    {
        $start = new DriverProcessOptions(
            $actorId,
            'claude',
            ['--print'],
            '/projects/scratch',
            accountId: None::create(),
        );

        $this->app->make(DriverLauncher::class)->start($start);
    }

    /**
     * Starts a process as the agent that is signed in.
     */
    protected function startProcess(string $command = 'npm test'): ProcessResource
    {
        $data = CreateBackgroundProcessData::new('tests', $command);

        return $this->dispatch(new CreateBackgroundProcessCommand($data));
    }

    /**
     * Writes what the process printed into the folder it shares with the journal, as its script does in the container.
     */
    protected function writeOutput(ProcessResource $process, string $text): void
    {
        $root = config()->string('journal.accounts.driver_stdio_root');
        $folder = new AgentContainer($process->actorId)->processesFolderIn($root);

        File::ensureDirectoryExists($folder);

        File::put("{$folder}/{$process->id}.log", $text);
    }

    /**
     * Writes the file the script of a process in the container starts with.
     */
    protected function markStarted(ProcessResource $process): void
    {
        $root = config()->string('journal.accounts.driver_stdio_root');
        $folder = new AgentContainer($process->actorId)->processesFolderIn($root);

        File::ensureDirectoryExists($folder);

        File::put("{$folder}/{$process->id}.group", "1\n");
    }

    /**
     * Records the end of the process, as its container does once nothing of it runs.
     */
    protected function recordEnd(ProcessResource $process, int $exitCode = 143): void
    {
        $data = RecordShellSegmentSignalData::new(ShellSegmentSignal::Stopped, now()->getTimestamp(), $exitCode);

        $this->dispatch(new RecordShellSegmentSignalCommand($process->id, $data));
    }

    /**
     * The last command run in the container.
     */
    protected function lastExec(): ExecStart
    {
        $last = array_last($this->docker->execs);

        $this->assertNotNull($last);

        return $last['start'];
    }
}
