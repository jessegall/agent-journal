<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Lexing\TokenReaders;

use Domain\Scripts\Language\Lexing\ScriptCursor;
use Domain\Scripts\Language\Lexing\ScriptToken;
use Domain\Scripts\Language\Lexing\ScriptTokenType;

/**
 * Reads one character that means nothing in a script, such as a lone =.
 */
final readonly class UnreadableReader implements TokenReader
{
    public function reads(ScriptCursor $cursor): bool
    {
        return ! $cursor->isAtEnd();
    }

    public function read(ScriptCursor $cursor): ScriptToken
    {
        $start = $cursor->position();
        $cursor->advance();

        return $cursor->tokenFrom($start, ScriptTokenType::Unreadable);
    }
}
