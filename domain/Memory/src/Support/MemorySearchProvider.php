<?php

declare(strict_types=1);

namespace Domain\Memory\Support;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Search\Contracts\SearchProvider;
use App\Search\Contracts\TieredSearch;
use App\Search\Dtos\RefreshCandidateQuery;
use App\Search\Dtos\SearchBatch;
use App\Search\Dtos\SearchQuery;
use App\Search\Dtos\SearchResult;
use App\Search\Dtos\TieredSearchSource;
use App\Search\Enums\ScoreTier;
use App\Support\Data\RecordIdentity;
use Domain\Memory\Models\Memory;

/**
 * Finds the caller's own memories by their words; another actor's memory is never a candidate, whoever asks.
 *
 * @deprecated
 */
final readonly class MemorySearchProvider implements SearchProvider
{
    public function __construct(private MemorySearchAccess $access, private TieredSearch $texts) {}

    public function search(SearchQuery|RefreshCandidateQuery $query): SearchBatch
    {
        $owner = $query->reader->actor;

        return $this->texts->search($query, new TieredSearchSource(
            admitted: fn () => self::ownedBy($owner),
            idColumn: 'id',
            titleColumn: 'text',
            columns: ['id', 'number', 'text'],
            titleOf: fn (Memory $memory): string => $memory->text,
            hitOf: self::hitOf(...),
            admitsOpen: fn (string $memoryId) => self::ownedBy($owner)->whereKey($memoryId)->exists()
                && $this->access->admitsOpen($query->reader, $memoryId),
            referenceOf: self::noReference(...),
        ));
    }

    /**
     * @return JournalBuilder<Memory>
     */
    private static function ownedBy(ActorReference $owner): JournalBuilder
    {
        return Memory::query()->ownedBy($owner);
    }

    /**
     * A memory is found by its words only: no written reference such as a number names one.
     */
    private static function noReference(): null
    {
        return null;
    }

    private static function hitOf(Memory $memory, ScoreTier $tier): SearchResult
    {
        return SearchResult::shortened(
            $memory->text,
            "Memory {$memory->number}",
            new RecordIdentity(Memory::linkType(), $memory->id),
            $tier,
        );
    }
}
