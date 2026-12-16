<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Lexing\TokenReaders;

use Domain\Scripts\Language\Lexing\ScriptCursor;
use Domain\Scripts\Language\Lexing\ScriptToken;
use Domain\Scripts\Language\Lexing\ScriptTokenType;
use Override;

/**
 * Reads a text in double quotes, in which a backslash escapes the character after it. A text ends on its own line.
 */
final readonly class TextReader implements TokenReader
{
    /**
     * The quote.
     */
    private const string QUOTE = '"';

    /**
     * The escape.
     */
    private const string ESCAPE = '\\';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reads(ScriptCursor $cursor): bool
    {
        return $cursor->peek() === self::QUOTE;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ScriptCursor $cursor): ScriptToken
    {
        $start = $cursor->position();

        $cursor->advance();

        while ($this->isInside($cursor)) {
            $this->skipCharacter($cursor);
        }

        if ($cursor->isAtLineEnd()) {
            return $cursor->tokenFrom($start, ScriptTokenType::UnclosedText);
        }

        $cursor->advance();

        return $cursor->tokenFrom($start, ScriptTokenType::Text);
    }

    /**
     * Whether the text goes on at the cursor.
     */
    private function isInside(ScriptCursor $cursor): bool
    {
        return ! $cursor->isAtLineEnd() && $cursor->peek() !== self::QUOTE;
    }

    /**
     * Moves the cursor past a character of the text, with the one it escapes.
     */
    private function skipCharacter(ScriptCursor $cursor): void
    {
        $escapesNext = $cursor->peek() === self::ESCAPE && $cursor->peek(1) !== ScriptCursor::NEWLINE;
        $count = $escapesNext ? 2 : 1;

        $cursor->advance($count);
    }
}
