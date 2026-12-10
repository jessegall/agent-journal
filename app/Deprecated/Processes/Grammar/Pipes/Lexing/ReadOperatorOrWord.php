<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes\Lexing;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Grammar\Syntax\LexerCursor;
use App\Deprecated\Processes\Grammar\Syntax\ShellWordScanner;

/**
 * Takes an operator if one starts here, or reads the next word.
 *
 * @deprecated
 */
final readonly class ReadOperatorOrWord implements Pipe
{
    public function __construct(private ShellWordScanner $words) {}

    public function handle(LexerCursor $cursor): LexerCursor
    {
        if ($cursor->readOperator()) {
            return $cursor;
        }

        $this->words->read($cursor);

        return $cursor;
    }
}
