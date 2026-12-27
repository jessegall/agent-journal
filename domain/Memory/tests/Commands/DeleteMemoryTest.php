<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Commands;

use Domain\Memory\Commands\DeleteMemory\DeleteMemoryCommand;
use Domain\Memory\Events\MemoryDeleted;
use Domain\Memory\Tests\Support\SeedsMemories;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteMemoryCommand::class)]
final class DeleteMemoryTest extends EngineTestCase
{
    use SeedsMemories;

    public function test_the_memory_goes(): void
    {
        $memory = $this->memory();

        $this->recordEvents();

        $this->dispatch(new DeleteMemoryCommand($memory->id));

        $this->assertDatabaseCount('memories', 0);
        $this->assertRaised(MemoryDeleted::class);
    }
}
