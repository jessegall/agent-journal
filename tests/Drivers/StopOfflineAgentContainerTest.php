<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\DockerProgramLauncher;
use App\Drivers\Listeners\StopOfflineAgentContainer;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\ProgramStartOptions;
use App\Engine\Presence\Commands\UpdateActorPresence\UpdateActorPresenceCommand;
use App\Engine\Presence\Commands\UpdateStaleActorPresences\UpdateStaleActorPresencesCommand;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use PhpOption\None;

#[Tests(StopOfflineAgentContainer::class)]
final class StopOfflineAgentContainerTest extends EngineTestCase
{
    public function test_an_agent_that_goes_offline_has_its_container_stopped(): void
    {
        $docker = new SeenDocker();
        $this->app->instance(DockerService::class, $docker);
        $this->app->instance(ProgramLauncher::class, $this->app->make(DockerProgramLauncher::class));
        config(['journal.accounts.driver_stdio_root' => storage_path('framework/testing/driver-stdio')]);
        $actorId = $this->actor()->getKey();
        $this->app->make(ProgramLauncher::class)->start(new ProgramStartOptions($actorId, 'claude', ['--print'], '/projects/scratch', None::create()));
        $this->dispatch(new UpdateActorPresenceCommand($actorId));
        $this->travel(16)->minutes();

        $this->dispatch(new UpdateStaleActorPresencesCommand(15));

        $this->assertSame(['container-1'], $docker->removedContainers);
    }
}
