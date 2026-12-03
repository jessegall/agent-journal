<?php

declare(strict_types=1);

namespace App\Records\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A number group was retired.
 */
final readonly class NumberGroupRetired implements RecordEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $groupId,
    ) {}
}
