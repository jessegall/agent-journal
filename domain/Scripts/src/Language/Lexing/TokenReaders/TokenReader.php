<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Lexing\TokenReaders;

use Domain\Scripts\Language\Lexing\ScriptCursor;
use Domain\Scripts\Language\Lexing\ScriptToken;

/**
 * Reads one type of token.
 */
interface TokenReader
{
    /**
     * Whether a token of this type starts at the cursor.
     */
    public function reads(ScriptCursor $cursor): bool;

    /**
     * Reads the token at the cursor.
     */
    public function read(ScriptCursor $cursor): ScriptToken;
}
