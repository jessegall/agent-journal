<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes\Lexing;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Grammar\Syntax\LexerCursor;

/**
 * Steps over the backslash and newline that continue the line.
 *
 * @deprecated
 */
final readonly class SkipLineContinuation implements Pipe
{
    public function handle(LexerCursor $cursor): LexerCursor
    {
        $cursor->position += 2;

        return $cursor;
    }
}
