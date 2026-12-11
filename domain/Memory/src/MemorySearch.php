<?php

declare(strict_types=1);

namespace Domain\Memory;

use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Memory\Models\Memory;
use PhpOption\Some;

/**
 * Finds the memory records whose text holds the words.
 */
final readonly class MemorySearch implements SearchProvider
{
    public function search(string $words, int $limit): array
    {
        $memoryRecords = Memory::query()->containingWords($words)->limit($limit)->get();

        return array_values($memoryRecords->map(self::hitOf(...))->all());
    }

    /**
     * Makes the search hit for a memory.
     */
    private static function hitOf(Memory $memory): SearchHit
    {
        $address = route('memories.show', $memory->id);
        $record = RecordReference::of($memory);
        $statusLine = Some::create($memory->status->value);

        return new SearchHit(
            $record,
            "#{$memory->number} {$memory->text}",
            $statusLine,
            $address,
        );
    }
}
