<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing;

use App\Engine\Parsing\Token;
use Override;

/**
 * The end of the range being lexed: a whole line, or the inside of backticks.
 */
final readonly class RangeEnd implements TokenListEnd
{
    #[Override]
    public function isReachedBy(Token $token): bool
    {
        return false;
    }

    #[Override]
    public function assertCanEndAt(LexingCursor $cursor): void {}
}
