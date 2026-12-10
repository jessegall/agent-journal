<?php

declare(strict_types=1);

namespace App\Records;

use App\Projects\Dtos\ProjectOwner;
use App\Support\Assign\AssignmentHolder;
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
