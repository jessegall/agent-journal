<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\DockerDriverLauncher;
use App\Drivers\SocketConnection;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dto\VolumeRemoval;
use App\Engine\Drivers\AgentContainer;
use App\Engine\Drivers\DriverProcessOptions;
use App\Engine\Options\None;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Settings\Contracts\InstallationId;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The life of an agent's container on the real Docker of this installation, run on demand with composer test:docker.
 */
#[Group('end-to-end')]
#[TestSubject(SocketConnection::class)]
final class SocketConnectionTest extends EngineTestCase
{
    /**
     * What the driver says first when it starts.
     */
    private const string DRIVER_NAME = 'Claude Code';

    public function test_a_driver_answers_from_its_container_which_is_made_again_after_it_stopped(): void
    {
        $actor = $this->actor();
        $launcher = $this->app->make(DockerDriverLauncher::class);

        $this->beforeApplicationDestroyed(fn () => $this->removeEverythingOf($actor, $launcher));

        $this->assertStringContainsString(self::DRIVER_NAME, $this->firstLineOf($actor));

        $first = $this->containerIdOf($actor);

        $this->assertStringContainsString(self::DRIVER_NAME, $this->firstLineOf($actor));
        $this->assertSame($first, $this->containerIdOf($actor));

        $this->app->make(DockerService::class)->stopContainer($first, 1);

        $this->assertStringContainsString(self::DRIVER_NAME, $this->firstLineOf($actor));
        $this->assertNotSame($first, $this->containerIdOf($actor));
    }

    /**
     * Removes the actor's container and every volume the test's own installation made.
     */
    private function removeEverythingOf(Actor $actor, DockerDriverLauncher $launcher): void
    {
        $docker = $this->app->make(DockerService::class);

        $launcher->stopAgentContainer($actor->actorId());

        foreach ($docker->volumes($this->app->make(InstallationId::class)->value()) as $volume) {
            $docker->removeVolume(new VolumeRemoval(VolumeInspectionData::from($volume)));
        }
    }

    /**
     * The first line Claude prints in the actor's container when it is asked for its version, which needs no login.
     */
    private function firstLineOf(Actor $actor): string
    {
        $connection = $this->app->make(DockerDriverLauncher::class)->start(
            new DriverProcessOptions(
                $actor->actorId(),
                'claude',
                ['--version'],
                WorkingFolderReader::SCRATCH_FOLDER,
                accountId: None::create(),
            ),
        );

        $line = $connection->readLine()->getOrElse('nothing');

        $connection->close();

        return $line;
    }

    /**
     * The id of the container the actor's turns run in now.
     */
    private function containerIdOf(Actor $actor): string
    {
        $name = new AgentContainer($actor->actorId())->name();

        return $this->app->make(DockerService::class)->inspectNamed($name)->get()->id;
    }
}
