<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Lexing\TokenReaders;

use Domain\Scripts\Language\Lexing\ScriptCursor;
use Domain\Scripts\Language\Lexing\ScriptToken;
use Domain\Scripts\Language\Lexing\ScriptTokenType;
use Override;

/**
 * Reads a comment: a line that starts with #.
 */
final readonly class CommentReader implements TokenReader
{
    #[Override]
    public function reads(ScriptCursor $cursor): bool
    {
        return $cursor->peek() === '#' && $cursor->isAtLineStart();
    }

    #[Override]
    public function read(ScriptCursor $cursor): ScriptToken
    {
        $start = $cursor->position();

        $cursor->moveTo($cursor->lineEnd());

        return $cursor->tokenFrom($start, ScriptTokenType::Comment);
    }
}
