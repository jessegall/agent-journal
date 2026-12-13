<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Lexing\TokenReaders;

use Domain\Scripts\Language\Lexing\ScriptCursor;
use Domain\Scripts\Language\Lexing\ScriptToken;
use Domain\Scripts\Language\Lexing\ScriptTokenType;
use Override;

/**
 * Reads the end of a line.
 */
final readonly class LineBreakReader implements TokenReader
{
    #[Override]
    public function reads(ScriptCursor $cursor): bool
    {
        return $cursor->peek() === ScriptCursor::NEWLINE;
    }

    #[Override]
    public function read(ScriptCursor $cursor): ScriptToken
    {
        $start = $cursor->position();

        $cursor->advance();

        return $cursor->tokenFrom($start, ScriptTokenType::LineBreak);
    }
}
