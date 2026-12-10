<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use App\Support\NumberedPage;
use Spatie\LaravelData\Dto;

/**
 * One page of the tasks the calling agent holds, by id, and how many it holds that match.
 *
 * @deprecated
 */
final class TaskList extends Dto
{
    /**
     * @param  list<TaskCard>  $cards
     */
    public function __construct(
        public readonly array $cards,
        public readonly NumberedPage $page,
        public readonly int $total,
    ) {}
}
