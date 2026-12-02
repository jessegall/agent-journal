<?php

declare(strict_types=1);

namespace App\Search\Data;

use Spatie\LaravelData\Dto;

/**
 * A result together with the source that returned it: its qualified key and label, as the search shows them.
 */
final class SourceHit extends Dto
{
    public function __construct(
        public readonly string $sourceKey,
        public readonly string $sourceLabel,
        public readonly SearchResult $result,
    ) {}

    public function identity(): HitIdentity
    {
        return $this->result->identity($this->sourceKey);
    }

    /**
     * Below zero when this hit comes first in the one global order: score descending, then the identity ascending.
     */
    public function compare(self $other): int
    {
        $order = $this->result->score->compare($other->result->score);

        if ($order !== 0) {
            return $order;
        }

        return $this->identity()->compare($other->identity());
    }

    /**
     * @param  list<self>  $hits
     * @return list<self>
     */
    public static function ordered(array $hits): array
    {
        usort($hits, fn (self $first, self $second) => $first->compare($second));

        return $hits;
    }
}
