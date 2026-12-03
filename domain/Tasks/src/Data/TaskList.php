<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Support\NumberedPaging;
use Spatie\LaravelData\Dto;

/**
 * One page of the tasks the calling agent holds, by id, and how many it holds that match.
 */
final class TaskList extends Dto
{
    /**
     * @param  list<TaskCard>  $cards
     */
    public function __construct(
        public readonly array $cards,
        public readonly NumberedPaging $page,
        public readonly int $total,
    ) {}
}
