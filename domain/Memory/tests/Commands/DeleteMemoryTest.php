<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Commands\DeleteMemory\DeleteMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Events\MemoryDeleted;
use Domain\Memory\Resources\MemoryResource;

#[CommandTest(DeleteMemoryCommand::class)]
final class DeleteMemoryTest extends EngineTestCase
{
    public function test_the_memory_goes(): void
    {
        $memory = $this->memory();

        $this->recordEvents();

        $this->dispatch(new DeleteMemoryCommand($memory->id));

        $this->assertDatabaseCount('memories', 0);
        $this->assertRaised(MemoryDeleted::class);
    }

    private function memory(): MemoryResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateMemoryCommand(CreateMemoryData::new(text: 'Run only the domain tests.', weight: 9)),
        );
    }
}
