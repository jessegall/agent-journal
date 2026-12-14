<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Lexing;

use App\Engine\Data\JournalData;

/**
 * Where something stands in a script: its line and its column, both from 1, and how many characters it takes.
 */
final class SourcePositionData extends JournalData
{
    public function __construct(public readonly int $line, public readonly int $column, public readonly int $length) {}

    /**
     * The place at the line and column, of the length.
     */
    public static function at(int $line, int $column, int $length): self
    {
        return new self($line, $column, $length);
    }
}
