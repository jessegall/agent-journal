<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Grammar\Unparsed\PipedCommandList;
use App\Deprecated\Shell\Enums\TokenType;

/**
 * Steps past the | or |& between two commands, and the newlines and comments after it.
 *
 * @deprecated
 */
final readonly class SkipPipeSymbol implements Pipe
{
    public function handle(PipedCommandList $commands): PipedCommandList
    {
        $cursor = $commands->cursor();
        $cursor->advance();
        $cursor->skip(TokenType::Newline, TokenType::Comment);

        return $commands;
    }
}
