<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Memory\Commands\DeleteMemory\DeleteMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Events\MemoryDeleted;
use Domain\Memory\MemoryDomain;
use Domain\Memory\Resources\MemoryResource;

#[Tests(DeleteMemoryCommand::class)]
final class DeleteMemoryTest extends EngineTestCase
{
    public function test_the_memory_goes(): void
    {
        $memory = $this->memory();
        $this->recordEvents();

        $this->dispatch(new DeleteMemoryCommand($this->actor()->getKey(), $memory->id));

        $this->assertDatabaseCount('memories', 0);
        $this->assertRaised(MemoryDeleted::class);
    }

    private function memory(): MemoryResource
    {
        return $this->domain(MemoryDomain::class)->create($this->actor(), new CreateMemoryData('Run only the domain tests.', 9));
    }
}
