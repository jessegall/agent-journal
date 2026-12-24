<?php

declare(strict_types=1);

namespace App\Engine\Records\Events;

/**
 * A record was shared.
 */
final readonly class RecordShared implements RecordShareEvent
{
    public function __construct(public string $shareId, public string $record) {}
}
