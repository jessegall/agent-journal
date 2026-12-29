<?php

declare(strict_types=1);

namespace Tests\Engine\Updates;

use App\Engine\Updates\Commands\CancelDockerMemory\CancelDockerMemoryCommand;
use App\Engine\Updates\Events\UpdateChanged;
use Illuminate\Filesystem\Filesystem;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesMachineFiles;

#[TestSubject(CancelDockerMemoryCommand::class)]
final class CancelDockerMemoryTest extends EngineTestCase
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

        $this->app->make(Filesystem::class)->ensureDirectoryExists("{$this->updates}/requests");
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

    public function test_the_updater_is_told_to_leave_the_memory_as_it_is(): void
    {
        $this->actor();
        $this->app->make(Filesystem::class)->put("{$this->updates}/requests/docker-memory", "12288\n");
        $this->recordEvents();

        $this->dispatch(new CancelDockerMemoryCommand());

        $this->assertFileDoesNotExist("{$this->updates}/requests/docker-memory");
        $this->assertFileExists("{$this->updates}/requests/docker-memory-cancel");
        $this->assertRaised(UpdateChanged::class);
    }
}
