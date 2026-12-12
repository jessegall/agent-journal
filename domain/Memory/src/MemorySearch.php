<?php

declare(strict_types=1);

namespace Domain\Memory;

use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Memory\Models\Memory;
use Override;

/**
 * Finds the memory records whose text holds the words.
 */
final readonly class MemorySearch implements SearchProvider
{
    #[Override]
    public function search(string $words, int $limit): array
    {
        return Memory::query()->containingWords($words)->limit($limit)->get()->map(self::hitOf(...))->values()->all();
    }

    /**
     * Makes the search hit for a memory.
     */
    private static function hitOf(Memory $memory): SearchHit
    {
        return SearchHit::of($memory, 'memories.show', "#{$memory->number} {$memory->text}")->withLine($memory->status->value);
    }
}
