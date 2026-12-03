<?php

declare(strict_types=1);

namespace App\Search\Data;

use App\Search\Enums\ScoreTier;
use Spatie\LaravelData\Dto;

/**
 * A certified hit a source returned that the search has not shown yet: its identity and tier only, never its
 * text, so it is reread and rechecked before it is shown.
 */
final class BufferedHit extends Dto
{
    public function __construct(
        public readonly HitIdentity $identity,
        public readonly ScoreTier $score,
    ) {}

    /**
     * Below zero when this hit comes first: the higher tier, then the identity ascending.
     */
    public function compare(self $other): int
    {
        $order = $this->score->compare($other->score);

        if ($order !== 0) {
            return $order;
        }

        return $this->identity->compare($other->identity);
    }
}
