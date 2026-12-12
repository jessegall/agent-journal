<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Lexing;

/**
 * Where something stands in a script: its line and its column, both from 1, and how many characters it takes.
 */
final readonly class SourcePosition
{
    public function __construct(public int $line, public int $column, public int $length) {}
}
