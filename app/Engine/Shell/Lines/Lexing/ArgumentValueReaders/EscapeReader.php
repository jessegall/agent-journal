<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Lexing\ArgumentValueReaders;

use App\Engine\Shell\Lines\ArgumentValue;
use App\Engine\Shell\Lines\Enums\ArgumentValueType;
use App\Engine\Shell\Lines\Lexing\LexingCursor;

/**
 * Reads a backslash and the character it makes plain; a backslash before a newline joins the lines.
 */
final readonly class EscapeReader implements ArgumentValueReader
{
    public function reads(LexingCursor $cursor): bool
    {
        return $cursor->peek() === '\\';
    }

    public function read(LexingCursor $cursor): ArgumentValue
    {
        $start = $cursor->position();
        $escaped = $cursor->peek(1);
        $cursor->advance(2);
        $text = $this->textOf($escaped);

        return new ArgumentValue(ArgumentValueType::Escape, $cursor->spanFrom($start), $text);
    }

    /**
     * The text an escaped character stands for: itself, nothing for a newline, a backslash at the very end.
     */
    private function textOf(string $escaped): string
    {
        return match ($escaped) {
            "\n" => '',
            '' => '\\',
            default => $escaped,
        };
    }
}
