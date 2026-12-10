<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\States\Concerns\HoldsItemsInHand;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * The plans an agent works on, oldest first: the last one is the plan in focus. It always holds one at least.
 *
 * @deprecated
 */
final class PlansInHand extends Data
{
    /**
     * @use HoldsItemsInHand<PlanInHand>
     */
    use HoldsItemsInHand;

    /**
     * @param  non-empty-list<PlanInHand>  $items
     */
    public function __construct(
        #[DataCollectionOf(PlanInHand::class)]
        public readonly array $items,
    ) {}
}
