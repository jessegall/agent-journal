<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of a list, and whether a next page follows.
 *
 * @deprecated
 */
#[TypeScript]
final class PublicationList extends Data
{
    /**
     * @param  list<PublicationCard>  $records
     */
    public function __construct(
        #[DataCollectionOf(PublicationCard::class)]
        public readonly array $records,
        public readonly int $page,
        public readonly bool $hasNextPage,
        public readonly string|null $next,
        public readonly int $total,
    ) {}

    /**
     * One page of records read with one more than the page holds, so the extra one says whether a next page follows.
     *
     * @template TRecord of Model
     *
     * @param  Collection<int, TRecord>  $fetched  every record read, the extra one included
     * @param  Collection<int, PublicationCard>  $cards  the card of each record read, in the same order
     */
    public static function ofFetched(Collection $fetched, Collection $cards, int $page, int $size, int $total): self
    {
        $hasNextPage = $fetched->count() > $size;
        $lastShown = $fetched->take($size)->last();
        $next = $hasNextPage ? (string) $lastShown?->getKey() : null;
        $shown = $cards->take($size)->all();
        $listed = array_values($shown);

        return new self($listed, $page, $hasNextPage, $next, $total);
    }
}
