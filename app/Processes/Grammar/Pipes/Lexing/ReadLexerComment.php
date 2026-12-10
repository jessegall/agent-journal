<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipes\Lexing;

use App\Bus\Contracts\Pipe;
use App\Processes\Grammar\Syntax\LexerCursor;
use App\Shell\Enums\TokenType;

/**
 * Emits a comment up to the newline or end of source.
 *
 * @deprecated
 */
final readonly class ReadLexerComment implements Pipe
{
    public function handle(LexerCursor $cursor): LexerCursor
    {
        $newline = strpos($cursor->source, "\n", $cursor->position);
        $end = $this->end($newline, $cursor);
        $cursor->emit(TokenType::Comment, $cursor->position, $end);
        $cursor->position = $end;

        return $cursor;
    }

    private function end(int|false $newline, LexerCursor $cursor): int
    {
        if ($newline !== false) {
            return $newline;
        }

        return strlen($cursor->source);
    }
}
