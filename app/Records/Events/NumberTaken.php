<?php

declare(strict_types=1);

namespace App\Records\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A number group handed out its next number.
 */
final readonly class NumberTaken implements RecordEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $groupId,
        public int $number,
    ) {}
}
