<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use Domain\Scripts\Language\Lexing\SourcePositionData;
use RuntimeException;

/**
 * A mistake in a script: where it stands, its line and column from 1 and how many characters it takes, and what is wrong.
 */
final class ScriptSyntaxError extends RuntimeException
{
    private function __construct(
        public readonly int $scriptLine,
        public readonly int $column,
        public readonly int $length,
        public readonly string $reason,
    ) {
        parent::__construct(__('scripts.language.syntax_error', ['script_line' => $scriptLine, 'reason' => $reason]));
    }

    /**
     * The mistake for the reason on a whole line.
     */
    public static function at(int $line, string $reason): self
    {
        return new self($line, 1, 0, $reason);
    }

    /**
     * The mistake for the reason at the position of what is wrong.
     */
    public static function atPosition(SourcePositionData $position, string $reason): self
    {
        return new self($position->line, $position->column, $position->length, $reason);
    }
}
