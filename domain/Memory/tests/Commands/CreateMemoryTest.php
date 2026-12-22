<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Commands;

use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Events\MemoryCreated;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreateMemoryCommand::class)]
final class CreateMemoryTest extends EngineTestCase
{
    private const string SAMPLE_RUN_ONLY_THE = 'Run only the domain tests.';

    public function test_a_memory_gets_the_sequence_number(): void
    {
        $this->recordEvents();

        $authenticatedActorId = $this->actor()->actorId();

        $first = $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new(self::SAMPLE_RUN_ONLY_THE, 9)));

        $second = $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new(self::SAMPLE_RUN_ONLY_THE, 9)));

        $this->assertSame(self::SAMPLE_RUN_ONLY_THE, $first->text);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(MemoryCreated::class, fn (MemoryCreated $event) => $event->number === $second->number);
    }

    public function test_a_blank_text_is_refused(): void
    {
        $this->actor();

        $this->assertThrows(
            fn () => $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new('  ', 9))),
            ValidationException::class,
        );

        $this->assertDatabaseCount('memories', 0);
    }

    public function test_a_memory_holds_up_to_a_thousand_characters_and_no_more(): void
    {
        $this->actor();

        $memory = $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new(str_repeat('a', 1000), 9)));

        $this->assertSame(1000, mb_strlen($memory->text));
        $this->assertThrows(
            fn () => $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new(str_repeat('a', 1001), 9))),
            ValidationException::class,
        );
    }
}
