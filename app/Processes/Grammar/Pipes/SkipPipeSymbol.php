<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipes;

use App\Bus\Contracts\Pipe;
use App\Processes\Grammar\Unparsed\PipedCommandList;
use App\Shell\Enums\TokenType;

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
