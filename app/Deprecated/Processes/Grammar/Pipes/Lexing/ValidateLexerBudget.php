<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes\Lexing;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Grammar\Syntax\LexerCursor;

/**
 * Checks the scan budget before reading the next token or separator.
 *
 * @deprecated
 */
final readonly class ValidateLexerBudget implements Pipe
{
    public function handle(LexerCursor $cursor): LexerCursor
    {
        $cursor->assertWithinBudget();

        return $cursor;
    }
}
