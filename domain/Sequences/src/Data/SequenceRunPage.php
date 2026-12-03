<?php

declare(strict_types=1);

namespace Domain\Sequences\Data;

use App\Support\NumberedPaging;
use Domain\Sequences\Models\SequenceRun;
use Spatie\LaravelData\Dto;

/**
 * One numbered page of an actor's runs, newest first, with how many runs the actor has in all.
 */
final class SequenceRunPage extends Dto
{
    /**
     * @param  list<SequenceRun>  $runs
     */
    public function __construct(
        public readonly array $runs,
        public readonly NumberedPaging $page,
        public readonly int $total,
    ) {}

    public function lastPage(): int
    {
        return max(1, (int) ceil($this->total / $this->page->size));
    }
}
