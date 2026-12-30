<?php

declare(strict_types=1);

namespace App\Engine\Records\Events;

/**
 * A record is no longer shared with some it was shared with.
 */
final readonly class RecordShareEnded implements RecordShareEvent
{
    /**
     * @param  string  $record  written type:id
     * @param  list<string>  $audiences  each written actor:id or project:id
     */
    public function __construct(public string $record, public array $audiences) {}
}
