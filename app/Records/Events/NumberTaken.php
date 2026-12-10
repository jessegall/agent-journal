<?php

declare(strict_types=1);

namespace App\Records\Events;

/**
 * A number group handed out its next number.
 *
 * @deprecated
 */
final readonly class NumberTaken implements RecordEvent
{
    public function __construct(
        public string $groupId,
        public int $number,
    ) {}
}
