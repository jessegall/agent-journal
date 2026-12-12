<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing;

use App\Engine\Shell\Parsing\Lexing\Tokens\Token;

/**
 * Where a list of tokens the lexer reads ends.
 */
interface TokenListEnd
{
    /**
     * Whether the token just read ends the list, so it is not part of it.
     */
    public function isReachedBy(Token $token): bool;

    /**
     * Refuses the line when the range ends before the list does.
     */
    public function assertCanEndAt(LexingCursor $cursor): void;
}
