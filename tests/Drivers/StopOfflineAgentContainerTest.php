<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\DockerDriverLauncher;
use App\Drivers\Listeners\StopOfflineAgentContainer;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\DriverProcessOptions;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Presence\Jobs\SetStaleActorsOffline;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Illuminate\Cache\CacheManager;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(StopOfflineAgentContainer::class)]
final class StopOfflineAgentContainerTest extends EngineTestCase
{
    private const string SEGMENT = '01JSEGMENTAAAAAAAAAAAAAAAA';

    public function test_an_agent_that_goes_offline_has_its_container_stopped(): void
    {
        $docker = $this->seenDocker();

        $this->agentWithContainer();

        $this->travel(16)->minutes();
        $this->app->make(SetStaleActorsOffline::class)();

        $this->assertSame(['container-1'], $docker->removedContainers);
    }

    public function test_an_agent_on_the_users_machine_that_goes_offline_leaves_every_container_alone(): void
    {
        $docker = $this->seenDocker();
        $actorId = $this->agentWithContainer();
        $tokenHash = DriverRun::hashOf('terminal-token');

        $this->dispatch(new CreateDriverRunCommand($actorId, 'chat', $tokenHash, TerminalDriver::class));
        $this->travel(16)->minutes();
        $this->app->make(SetStaleActorsOffline::class)();

        $this->assertSame([], $docker->removedContainers);
    }

    public function test_an_agent_whose_command_still_runs_keeps_its_container_until_the_command_ends(): void
    {
        $docker = $this->seenDocker();
        $actorId = $this->agentWithContainer();
        $segments = $this->startCommandOf($actorId);

        $this->travel(16)->minutes();

        $this->app->make(SetStaleActorsOffline::class)();

        $removedWhileRunning = $docker->removedContainers;

        $segments->stop(self::SEGMENT, Carbon::now()->getTimestamp(), 0);

        $this->app->make(SetStaleActorsOffline::class)();

        $this->assertSame([], $removedWhileRunning);
        $this->assertSame(['container-1'], $docker->removedContainers);
    }

    public function test_a_command_an_earlier_version_kept_in_another_form_keeps_no_agent_online(): void
    {
        $docker = $this->seenDocker();
        $actorId = $this->agentWithContainer();
        $key = 'shell-call-segment:'.self::SEGMENT;
        $cache = $this->app->make(CacheManager::class);

        $this->startCommandOf($actorId);

        $cache->put($key, Arr::except($cache->get($key), ['isOfNative']));

        $this->travel(16)->minutes();
        $this->app->make(SetStaleActorsOffline::class)();

        $this->assertSame(['container-1'], $docker->removedContainers);
    }

    public function test_a_command_whose_container_is_gone_keeps_no_agent_online(): void
    {
        $docker = $this->seenDocker();
        $actorId = $this->actor()->actorId();

        $this->startCommandOf($actorId);
        $this->travel(1)->minutes();
        $this->startContainerOf($actorId);

        $this->travel(16)->minutes();
        $this->app->make(SetStaleActorsOffline::class)();

        $this->assertSame(['container-1'], $docker->removedContainers);
    }

    private function seenDocker(): SeenDocker
    {
        $docker = new SeenDocker();

        config(['journal.accounts.driver_stdio_root' => storage_path('framework/testing/driver-stdio')]);

        $this->app->instance(DockerService::class, $docker);
        $this->app->instance(LockedFileSource::class, new SeenFileSource());
        $this->app->instance(DriverLauncher::class, $this->app->make(DockerDriverLauncher::class));

        return $docker;
    }

    private function agentWithContainer(): string
    {
        $actorId = $this->actor()->actorId();

        $this->startContainerOf($actorId);

        return $actorId;
    }

    private function startContainerOf(string $actorId): void
    {
        $tokenHash = DriverRun::hashOf("run-{$actorId}");

        $this->dispatch(new CreateDriverRunCommand($actorId, 'chat', $tokenHash, StreamJsonDriver::class));

        $start = new DriverProcessOptions($actorId, 'claude', ['--print'], '/projects/scratch');

        $this->app->make(DriverLauncher::class)->start($start);

        $this->dispatch(new RecordActorPresenceCommand($actorId));
    }

    private function startCommandOf(string $actorId): ShellSegmentCache
    {
        $wrapped = [WrappedSegmentData::from([
            'id' => self::SEGMENT,
            'text' => 'npm test',
        ])];

        $this->dispatch(new RecordShellSegmentsCommand($actorId, 'toolu_1', $wrapped));

        $segments = $this->app->make(ShellSegmentCache::class);

        $segments->start(self::SEGMENT, Carbon::now()->getTimestamp());

        return $segments;
    }
}
