<?php

declare(strict_types=1);

namespace Domain\Memory\Dtos;

use Spatie\LaravelData\Dto;

/**
 * One page of the calling actor's memories, heaviest first, with how many there are in all.
 *
 * @deprecated
 */
final class MemoryPage extends Dto
{
    /**
     * @param  list<MemoryCard>  $cards
     */
    public function __construct(
        public readonly array $cards,
        public readonly int $page,
        public readonly int $perPage,
        public readonly int $total,
    ) {}
}
