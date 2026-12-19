<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Commands\DeleteMemory\DeleteMemoryCommand;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Data\MemoryCardData;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Http\MemoryCard;
use Domain\Memory\Models\Memory;

#[Tests(MemoryCard::class)]
final class MemoryCardTest extends EngineTestCase
{
    /**
     * The text.
     */
    private const string TEXT = 'Run only the domain tests.';

    /**
     * The changed text.
     */
    private const string CHANGED_TEXT = 'Run the engine tests too.';

    public function test_a_memory_shows_its_text_and_its_address(): void
    {
        $reference = $this->reference();

        $card = $this->cardOf($reference);

        $this->assertInstanceOf(MemoryCardData::class, $card);
        $this->assertSame(self::TEXT, $card->text);
        $this->assertSame(route('memories.show', $reference->id), $card->href);
    }

    public function test_a_changed_memory_shows_its_new_text(): void
    {
        $reference = $this->reference();

        $this->dispatch(
            new UpdateMemoryCommand($reference->id, UpdateMemoryData::new(self::CHANGED_TEXT)),
        );

        $this->assertSame(self::CHANGED_TEXT, $this->cardOf($reference)->text);
    }

    public function test_a_deleted_memory_has_no_card(): void
    {
        $reference = $this->reference();

        $this->dispatch(new DeleteMemoryCommand($reference->id));

        $this->assertSame([], $this->domain(RecordCardRegistry::class)->cardsOf([$reference]));
    }

    /**
     * A new memory of the signed-in actor.
     */
    private function reference(): RecordReference
    {
        $this->actor();

        $memory = $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new(text: self::TEXT, weight: 9)));

        return RecordReference::to(Memory::class, $memory->id);
    }

    /**
     * The card of the memory.
     */
    private function cardOf(RecordReference $reference): MemoryCardData
    {
        $card = $this->domain(RecordCardRegistry::class)->cardsOf([$reference])[$reference->toText()];

        $this->assertInstanceOf(MemoryCardData::class, $card);

        return $card;
    }
}
