<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Stored\Data;

use App\Deprecated\Search\SearchProgress;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use App\Deprecated\Search\Stored\Data\StoredSourceProgress;
use App\Deprecated\Search\Stored\Data\StoredSearchHit;

/**
 * A search's progress as its stored state writes it: the words, scope and limit, each source's progress, what was
 * shown, the last hit shown and the call counts.
 *
 * @deprecated
 */
#[MapName(SnakeCaseMapper::class)]
final class StoredSearchProgress extends Data
{
    /**
     * @param  list<StoredSourceProgress>  $sources
     * @param  list<string>  $delivered
     */
    public function __construct(
        public readonly string $words,
        public readonly string|null $within,
        public readonly int $limit,
        #[DataCollectionOf(StoredSourceProgress::class)]
        public readonly array $sources,
        public readonly array $delivered,
        public readonly StoredSearchHit|null $lastShown,
        public readonly int $idleCalls,
        public readonly int $calls,
    ) {}

    public static function fromSearchProgress(SearchProgress $progress): self
    {
        return self::from([
            'words' => $progress->words->text,
            'within' => $progress->within,
            'limit' => $progress->limit,
            'sources' => array_values($progress->sources),
            'delivered' => $progress->delivered,
            'lastShown' => self::lastShown($progress),
            'idle_calls' => $progress->idleCalls,
            'calls' => $progress->calls,
        ]);
    }

    private static function lastShown(SearchProgress $progress): StoredSearchHit|null
    {
        if ($progress->lastShown === null) {
            return null;
        }

        return StoredSearchHit::fromBufferedHit($progress->lastShown);
    }
}
