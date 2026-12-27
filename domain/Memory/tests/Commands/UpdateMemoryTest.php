<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Commands;

use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Events\MemoryUpdated;
use Domain\Memory\Tests\Support\SeedsMemories;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateMemoryCommand::class)]
final class UpdateMemoryTest extends EngineTestCase
{
    use SeedsMemories;

    private const string NEW_TEXT = 'Run only the tests of the domain.';

    public function test_the_segments_given_change(): void
    {
        $memory = $this->memory();

        $this->recordEvents();

        $updated = $this->dispatch(
            new UpdateMemoryCommand($memory->id, UpdateMemoryData::new(self::NEW_TEXT)),
        );

        $this->assertSame(self::NEW_TEXT, $updated->text);
        $this->assertRaised(MemoryUpdated::class);
    }
}
