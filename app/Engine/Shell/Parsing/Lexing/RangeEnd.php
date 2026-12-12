<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing;

use App\Engine\Shell\Parsing\Lexing\Tokens\Token;

/**
 * The end of the range being lexed: a whole line, or the inside of backticks.
 */
final readonly class RangeEnd implements TokenListEnd
{
    public function isReachedBy(Token $token): bool
    {
        return false;
    }

    public function assertCanEndAt(LexingCursor $cursor): void {}
}
