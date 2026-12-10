<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Events;

use App\Deprecated\Records\Events\RecordEvent;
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
