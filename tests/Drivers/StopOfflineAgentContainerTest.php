<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\DockerProgramLauncher;
use App\Drivers\Listeners\StopOfflineAgentContainer;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\ProgramStartOptions;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Presence\Commands\UpdateStaleActorPresences\UpdateStaleActorPresencesCommand;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Carbon;
use PhpOption\None;

#[ListenerTest(StopOfflineAgentContainer::class)]
final class StopOfflineAgentContainerTest extends EngineTestCase
{
    private const string SEGMENT = '01JSEGMENTAAAAAAAAAAAAAAAA';

    public function test_an_agent_that_goes_offline_has_its_container_stopped(): void
    {
        $docker = $this->seenDocker();

        $this->agentWithContainer();

        $this->travel(16)->minutes();
        $this->dispatch(new UpdateStaleActorPresencesCommand(15));

        $this->assertSame(['container-1'], $docker->removedContainers);
    }

    public function test_an_agent_on_the_users_machine_that_goes_offline_leaves_every_container_alone(): void
    {
        $docker = $this->seenDocker();
        $actorId = $this->agentWithContainer();
        $tokenHash = DriverRun::hashOf('terminal-token');

        $this->dispatch(new CreateDriverRunCommand($actorId, 'inbox:chat', $tokenHash, TerminalDriver::class, None::create()));
        $this->travel(16)->minutes();
        $this->dispatch(new UpdateStaleActorPresencesCommand(15));

        $this->assertSame([], $docker->removedContainers);
    }

    public function test_an_agent_whose_command_still_runs_keeps_its_container_until_the_command_ends(): void
    {
        $docker = $this->seenDocker();
        $actorId = $this->agentWithContainer();
        $segments = $this->startCommandOf($actorId);

        $this->travel(16)->minutes();

        $this->dispatch(new UpdateStaleActorPresencesCommand(15));

        $removedWhileRunning = $docker->removedContainers;

        $segments->stop(self::SEGMENT, Carbon::now()->getTimestamp(), 0);

        $this->dispatch(new UpdateStaleActorPresencesCommand(15));

        $this->assertSame([], $removedWhileRunning);
        $this->assertSame(['container-1'], $docker->removedContainers);
    }

    public function test_a_command_whose_container_is_gone_keeps_no_agent_online(): void
    {
        $docker = $this->seenDocker();
        $actorId = $this->actor()->getKey();

        $this->startCommandOf($actorId);
        $this->travel(1)->minutes();
        $this->startContainerOf($actorId);

        $this->travel(16)->minutes();
        $this->dispatch(new UpdateStaleActorPresencesCommand(15));

        $this->assertSame(['container-1'], $docker->removedContainers);
    }

    private function seenDocker(): SeenDocker
    {
        $docker = new SeenDocker();

        $this->app->instance(DockerService::class, $docker);
        $this->app->instance(LockedFileSource::class, new SeenFileSource());
        $this->app->instance(ProgramLauncher::class, $this->app->make(DockerProgramLauncher::class));

        config(['journal.accounts.driver_stdio_root' => storage_path('framework/testing/driver-stdio')]);

        return $docker;
    }

    private function agentWithContainer(): string
    {
        $actorId = $this->actor()->getKey();

        $this->startContainerOf($actorId);

        return $actorId;
    }

    private function startContainerOf(string $actorId): void
    {
        $tokenHash = DriverRun::hashOf("run-{$actorId}");

        $this->dispatch(new CreateDriverRunCommand($actorId, 'inbox:chat', $tokenHash, StreamJsonDriver::class, None::create()));

        $start = new ProgramStartOptions($actorId, 'claude', ['--print'], '/projects/scratch', None::create());

        $this->app->make(ProgramLauncher::class)->start($start);

        $this->dispatch(new RecordActorPresenceCommand($actorId));
    }

    private function startCommandOf(string $actorId): ShellSegmentCache
    {
        $wrapped = [WrappedSegmentData::from(['id' => self::SEGMENT, 'text' => 'npm test'])];

        $this->dispatch(new RecordShellSegmentsCommand($actorId, 'toolu_1', 'npm test', 'npm test', $wrapped));

        $segments = $this->app->make(ShellSegmentCache::class);

        $segments->start(self::SEGMENT, Carbon::now()->getTimestamp());

        return $segments;
    }
}
