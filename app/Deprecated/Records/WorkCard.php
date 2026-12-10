<?php

declare(strict_types=1);

namespace App\Deprecated\Records;

use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Support\Assign\AssignmentHolder;
use PhpOption\Option;

/**
 * @deprecated
 */
final readonly class WorkCard
{
    /** @param Option<AssignmentHolder> $holder */
    public function __construct(
        public string $id,
        public int $number,
        public string $title,
        public ProjectOwner $owner,
        public Option $holder,
    ) {}
}
