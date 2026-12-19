<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Events\MemoryUpdated;
use Domain\Memory\Resources\MemoryResource;

#[CommandTest(UpdateMemoryCommand::class)]
final class UpdateMemoryTest extends EngineTestCase
{
    private const string SAMPLE_RUN_ONLY_THE = 'Run only the tests of the domain.';

    public function test_the_segments_given_change(): void
    {
        $memory = $this->memory();

        $this->recordEvents();

        $updated = $this->dispatch(
            new UpdateMemoryCommand($memory->id, UpdateMemoryData::new(self::SAMPLE_RUN_ONLY_THE)),
        );

        $this->assertSame(self::SAMPLE_RUN_ONLY_THE, $updated->text);
        $this->assertRaised(MemoryUpdated::class);
    }

    private function memory(): MemoryResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateMemoryCommand(CreateMemoryData::new(text: 'Run only the domain tests.', weight: 9)),
        );
    }
}
