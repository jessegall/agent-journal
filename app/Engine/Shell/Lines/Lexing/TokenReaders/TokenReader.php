<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Lexing\TokenReaders;

use App\Engine\Shell\Lines\Lexing\LexingCursor;
use App\Engine\Shell\Lines\Lexing\Tokens\Token;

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
