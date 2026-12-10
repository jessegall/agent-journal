<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes\Lexing;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Grammar\Syntax\LexerCursor;

/**
 * Steps over a horizontal separator.
 *
 * @deprecated
 */
final readonly class SkipLexerSpace implements Pipe
{
    public function handle(LexerCursor $cursor): LexerCursor
    {
        $cursor->position++;

        return $cursor;
    }
}
