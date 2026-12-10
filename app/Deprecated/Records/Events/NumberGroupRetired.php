<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Events;

use App\Deprecated\Records\Events\RecordEvent;
/**
 * A number group was retired.
 *
 * @deprecated
 */
final readonly class NumberGroupRetired implements RecordEvent
{
    public function __construct(
        public string $groupId,
    ) {}
}
