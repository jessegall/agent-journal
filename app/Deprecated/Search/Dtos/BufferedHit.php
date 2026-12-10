<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Dtos;

use App\Deprecated\Search\Enums\ScoreTier;
use Spatie\LaravelData\Dto;
use App\Deprecated\Search\Dtos\HitIdentity;

/**
 * A certified hit a source returned that the search has not shown yet: its identity and tier only, never its
 * text, so it is reread and rechecked before it is shown.
 *
 * @deprecated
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

        if ($this->hasDifferentOrder($order)) {
            return $order;
        }

        return $this->identity->compare($other->identity);
    }

    private function hasDifferentOrder(int $order): bool
    {
        return $order !== 0;
    }
}
