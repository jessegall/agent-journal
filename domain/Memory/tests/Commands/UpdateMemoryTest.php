<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Events\MemoryUpdated;
use Domain\Memory\MemoryStore;
use Domain\Memory\Resources\MemoryResource;

#[Tests(UpdateMemoryCommand::class)]
final class UpdateMemoryTest extends EngineTestCase
{
    private const string SAMPLE_RUN_ONLY_THE = 'Run only the tests of the domain.';

    public function test_the_parts_given_change(): void
    {
        $memory = $this->memory();
        $this->recordEvents();

        $updated = $this->dispatch(new UpdateMemoryCommand($this->actor()->getKey(), $memory->id, new UpdateMemoryData(text: self::SAMPLE_RUN_ONLY_THE)));

        $this->assertSame(self::SAMPLE_RUN_ONLY_THE, $updated->text);
        $this->assertRaised(MemoryUpdated::class);
    }

    private function memory(): MemoryResource
    {
        return $this->domain(MemoryStore::class)->create($this->actor(), new CreateMemoryData('Run only the domain tests.', 9));
    }
}
