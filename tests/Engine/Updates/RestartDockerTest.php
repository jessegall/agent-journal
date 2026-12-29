<?php

declare(strict_types=1);

namespace Tests\Engine\Updates;

use App\Engine\Updates\Commands\CancelDockerMemory\CancelDockerMemoryCommand;
use App\Engine\Updates\Commands\RestartDocker\RestartDockerCommand;
use App\Engine\Updates\DockerMemoryFolder;
use App\Engine\Updates\Events\UpdateChanged;
use Illuminate\Filesystem\Filesystem;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesMachineFiles;

#[TestSubject(RestartDockerCommand::class)]
final class RestartDockerTest extends EngineTestCase
{
    use WritesMachineFiles;

    private string $updates;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->updates = sys_get_temp_dir().'/journal-restart-'.bin2hex(random_bytes(4));
        config(['journal.updates.folder' => $this->updates]);

        $this->writeMachine(14, 14, 8);

        $this->app->make(Filesystem::class)->ensureDirectoryExists("{$this->updates}/reports");
        $this->app->make(Filesystem::class)->put("{$this->updates}/reports/docker-app", 'OrbStack');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->app->make(Filesystem::class)->deleteDirectory($this->updates);

        parent::tearDown();
    }

    public function test_the_script_outside_docker_is_asked_to_restart_it_and_the_restart_shows(): void
    {
        $this->actor();
        $this->recordEvents();

        $this->dispatch(new RestartDockerCommand());

        $this->assertFileExists("{$this->updates}/requests/docker-restart");
        $resize = $this->app->make(DockerMemoryFolder::class)->resize()->getOrThrow(new \LogicException('No restart.'));
        $this->assertTrue($resize->isRestartOnly());
        $this->assertTrue($resize->canCancel());
        $this->assertRaised(UpdateChanged::class);
    }

    public function test_a_cancel_withdraws_the_restart(): void
    {
        $this->actor();
        $this->dispatch(new RestartDockerCommand());

        $this->dispatch(new CancelDockerMemoryCommand());

        $this->assertFileDoesNotExist("{$this->updates}/requests/docker-restart");
    }

    public function test_nothing_is_asked_where_docker_cannot_be_restarted(): void
    {
        $this->actor();
        $this->app->make(Filesystem::class)->delete("{$this->updates}/reports/docker-app");

        $this->dispatch(new RestartDockerCommand());

        $this->assertFileDoesNotExist("{$this->updates}/requests/docker-restart");
    }
}
