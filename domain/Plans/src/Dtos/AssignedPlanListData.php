<?php

declare(strict_types=1);

namespace Domain\Plans\Dtos;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Dto;

/**
 * One page of the plans the calling agent holds, with the page asked for and the total from the same snapshot.
 *
 * @method static static from(AssignedPlanList|array<string, mixed> $payload)
 */
final class AssignedPlanListData extends Dto
{
    /**
     * @param  list<AssignedPlanCard>  $cards
     */
    public function __construct(
        #[DataCollectionOf(AssignedPlanCard::class)]
        public readonly array $cards,
        public readonly int $page,
        public readonly int $perPage,
        public readonly int $total,
    ) {}

    public static function fromList(AssignedPlanList $page): self
    {
        return self::from([
            'cards' => AssignedPlanCard::collect($page->cards),
            'page' => $page->page->number,
            'perPage' => $page->page->size,
            'total' => $page->total,
        ]);
    }
}
