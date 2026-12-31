<?php

declare(strict_types=1);

namespace Domain\Tags\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Optional;

/**
 * A tagged record as an agent reads it: its reference, its title and its state.
 */
final class TaggedRecordData extends JournalData
{
    /**
     * @param  string  $record
     * @param  string  $title
     * @param  string|Optional  $line
     */
    public function __construct(
        public readonly string $record,
        public readonly string $title,
        public readonly string|Optional $line,
    ) {}
}
