<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\TokenReaders;

use App\Engine\Shell\Parsing\Lexing\LexingCursor;
use App\Engine\Shell\Parsing\Lexing\Tokens\Token;

/**
 * Reads one kind of token at the cursor.
 */
interface TokenReader
{
    /**
     * Whether a token of this kind starts at the cursor.
     */
    public function reads(LexingCursor $cursor): bool;

    /**
     * Reads the token at the cursor and moves the cursor past it.
     */
    public function read(LexingCursor $cursor): Token;
}
