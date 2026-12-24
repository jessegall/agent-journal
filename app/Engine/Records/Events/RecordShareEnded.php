<?php

declare(strict_types=1);

namespace App\Engine\Records\Events;

/**
 * A record is no longer shared with one it was shared with.
 */
final readonly class RecordShareEnded implements RecordShareEvent
{
    public function __construct(public string $shareId, public string $record) {}
}
