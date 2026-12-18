<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Lexing;

use App\Engine\Options\Option;
use App\Engine\Parsing\SourceCursor;

/**
 * Travels through a script one character at a time while its tokens are read.
 */
final class ScriptCursor extends SourceCursor
{
    /**
     * The characters between two tokens of one line.
     */
    public const string BLANKS = " \t\r\v\f";

    /**
     * Moves the cursor past the blanks at it, on its own line.
     */
    public function skipBlanks(): void
    {
        while (! $this->isAtEnd() && str_contains(self::BLANKS, $this->peek())) {
            $this->advance();
        }
    }

    /**
     * Whether the cursor is at the end of its line.
     */
    public function isAtLineEnd(): bool
    {
        return $this->isAtEnd() || $this->peek() === self::NEWLINE;
    }

    /**
     * Whether only blanks stand before the cursor on its line.
     */
    public function isAtLineStart(): bool
    {
        $read = substr($this->source, 0, $this->position());
        $before = rtrim($read, self::BLANKS);

        return Option::fromText($before)->isEmpty() || str_ends_with($before, self::NEWLINE);
    }

    /**
     * The token from an offset up to the cursor.
     */
    public function tokenFrom(int $start, ScriptTokenType $type): ScriptToken
    {
        $span = $this->spanFrom($start);
        $text = $span->slice($this->source);

        return new ScriptToken($type, $text, $span);
    }
}
