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
        return $cursor->isAt(self::QUOTE);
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
        return ! $cursor->isAtLineEnd() && ! $cursor->isAt(self::QUOTE);
    }

    /**
     * Moves the cursor past a character of the text, with the one it escapes.
     */
    private function skipCharacter(ScriptCursor $cursor): void
    {
        $escapesNext = $cursor->isAt(self::ESCAPE) && ! $cursor->isAt(ScriptCursor::NEWLINE, 1);
        $count = $escapesNext ? 2 : 1;

        $cursor->advance($count);
    }
}
