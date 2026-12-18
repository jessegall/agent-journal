<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Lexing\TokenReaders;

use Domain\Scripts\Language\Lexing\ScriptCursor;
use Domain\Scripts\Language\Lexing\ScriptToken;
use Domain\Scripts\Language\Lexing\ScriptTokenType;
use Override;

/**
 * Reads a word up to a blank or a symbol: a name, or anything else.
 */
final readonly class WordReader implements TokenReader
{
    /**
     * The characters a word ends at.
     */
    private const string BOUNDARIES = ScriptCursor::BLANKS.ScriptCursor::NEWLINE.'()=+!<>,:"';

    /**
     * The name.
     */
    private const string NAME = '~^[A-Za-z_]\w*(\.\w+)*$~D';

    /**
     * The words that look like a name and are a value.
     */
    private const array NAMED_VALUES = [
        'true',
        'false',
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reads(ScriptCursor $cursor): bool
    {
        return ! $cursor->isAtEnd() && ! $cursor->isAtOneOf(self::BOUNDARIES);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ScriptCursor $cursor): ScriptToken
    {
        $start = $cursor->position();

        $cursor->skipUntilAny(self::BOUNDARIES);

        $word = $cursor->tokenFrom($start, ScriptTokenType::Word);

        if ($this->isName($word->text)) {
            return $cursor->tokenFrom($start, ScriptTokenType::Name);
        }

        return $word;
    }

    /**
     * Whether the word is a name, or names joined by dots.
     */
    private function isName(string $word): bool
    {
        return preg_match(self::NAME, $word) === 1 && ! in_array($word, self::NAMED_VALUES, true);
    }
}
