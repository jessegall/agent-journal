<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use App\Engine\Data\JournalData;
use Domain\Memory\Dto\FadedMemory;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a compaction did to the memories of an agent, in the dialog of its mark: those that were removed and those that
 * faded.
 */
#[TypeScript]
final class FadedMemoriesMarkData extends JournalData
{
    /**
     * @param  list<FadedMemoryData>  $removed
     * @param  list<FadedMemoryData>  $faded
     */
    public function __construct(
        #[DataCollectionOf(FadedMemoryData::class)]
        public readonly array $removed,
        #[DataCollectionOf(FadedMemoryData::class)]
        public readonly array $faded,
    ) {}

    /**
     * The memories a compaction touched, each under what became of it.
     *
     * @param  list<FadedMemory>  $memories
     * @return self
     */
    public static function ofMemories(array $memories): self
    {
        [$removed, $faded] = collect($memories)->partition('isRemoved');

        return new self(
            array_map(FadedMemoryData::fromFadedMemory(...), array_values($removed->all())),
            array_map(FadedMemoryData::fromFadedMemory(...), array_values($faded->all())),
        );
    }
}
