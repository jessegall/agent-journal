<?php

declare(strict_types=1);

namespace Domain\Plans\Dtos;

use Domain\Tasks\Dtos\TaskWaitPair;
use Spatie\LaravelData\Dto;

/**
 * What undoes an applied suggestion: the waits to add back and to remove again, valid only at the version it left.
 */
final class PlanGraphUndo extends Dto
{
    /**
     * @param  list<TaskWaitPair>  $added
     * @param  list<TaskWaitPair>  $removed
     */
    public function __construct(
        public readonly string $version,
        public readonly array $added,
        public readonly array $removed,
    ) {}
}
