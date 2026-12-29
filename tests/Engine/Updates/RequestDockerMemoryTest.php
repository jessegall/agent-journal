<?php

declare(strict_types=1);

namespace Tests\Engine\Updates;

use App\Engine\Machine\MachineShares;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Updates\Commands\RequestDockerMemory\RequestDockerMemoryCommand;
use App\Engine\Updates\Events\UpdateChanged;
use Illuminate\Filesystem\Filesystem;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesMachineFiles;

#[TestSubject(RequestDockerMemoryCommand::class)]
final class RequestDockerMemoryTest extends EngineTestCase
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

        $this->updates = sys_get_temp_dir().'/journal-memory-'.bin2hex(random_bytes(4));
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

    public function test_the_updater_is_asked_for_the_memory_a_user_chose(): void
    {
        $this->actor();
        $this->dispatch(new UpdateSettingCommand(MachineShares::TOTAL, 12288));
        $this->recordEvents();

        $this->dispatch(new RequestDockerMemoryCommand());

        $this->assertSame("12288\n", $this->app->make(Filesystem::class)->get("{$this->updates}/requests/docker-memory"));
        $this->assertRaised(UpdateChanged::class);
    }

    public function test_nothing_is_asked_where_docker_cannot_be_resized(): void
    {
        $this->actor();
        $this->dispatch(new UpdateSettingCommand(MachineShares::TOTAL, 12288));
        $this->app->make(Filesystem::class)->delete("{$this->updates}/reports/docker-app");

        $this->dispatch(new RequestDockerMemoryCommand());

        $this->assertFileDoesNotExist("{$this->updates}/requests/docker-memory");
    }
}
