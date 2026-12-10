<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos\Support;

use Domain\Problems\Models\ProblemChange;
use Illuminate\Support\Collection;

/**
 * A page of changes after a sequence, with the sequence of the oldest change still kept, 0 when none is.
 *
 * @deprecated
 */
final readonly class ProblemChangePage
{
    /**
     * @param  Collection<int, ProblemChange>  $changes
     */
    public function __construct(
        public Collection $changes,
        public int $oldestSequence,
    ) {}
}
