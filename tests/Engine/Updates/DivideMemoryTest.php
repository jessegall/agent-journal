<?php

declare(strict_types=1);

namespace Tests\Engine\Updates;

use App\Engine\Machine\MachineShares;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\ProcessQueue;
use App\Engine\Updates\Listeners\DivideMemory;
use Illuminate\Support\Facades\File;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesMachineFiles;

#[TestSubject(DivideMemory::class)]
final class DivideMemoryTest extends EngineTestCase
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
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->updates);

        parent::tearDown();
    }

    public function test_another_share_for_the_agents_reaches_their_docker_and_another_setting_does_not(): void
    {
        $this->actingOwner();

        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 2));
        $this->assertFileDoesNotExist("{$this->updates}/requests/agent-memory");

        $this->dispatch(new UpdateSettingCommand(MachineShares::AGENT_MEMORY, 4096));
        $this->assertStringEqualsFile("{$this->updates}/requests/agent-memory", (string) (4 * MachineShares::GIGABYTE)."\n");
    }
}
