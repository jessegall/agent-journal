<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Events\MemoryCreated;
use Illuminate\Validation\ValidationException;

#[CommandTest(CreateMemoryCommand::class)]
final class CreateMemoryTest extends EngineTestCase
{
    private const string SAMPLE_RUN_ONLY_THE = 'Run only the domain tests.';

    public function test_a_memory_gets_the_sequence_number(): void
    {
        $this->recordEvents();

        $authenticatedActorId = $this->actor()->getKey();

        $first = $this->dispatch(new CreateMemoryCommand(CreateMemoryData::from([
            'text' => self::SAMPLE_RUN_ONLY_THE,
            'weight' => 9,
        ])));

        $second = $this->dispatch(new CreateMemoryCommand(CreateMemoryData::from([
            'text' => self::SAMPLE_RUN_ONLY_THE,
            'weight' => 9,
        ])));

        $this->assertSame(self::SAMPLE_RUN_ONLY_THE, $first->text);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(MemoryCreated::class, fn (MemoryCreated $event) => $event->number === $second->number);
    }

    public function test_a_blank_text_is_refused(): void
    {
        $this->actor();

        $command = new CreateMemoryCommand(CreateMemoryData::from([
            'text' => '  ',
            'weight' => 9,
        ]));

        $this->assertThrows(fn () => $this->dispatch($command), ValidationException::class);
        $this->assertDatabaseCount('memories', 0);
    }
}
