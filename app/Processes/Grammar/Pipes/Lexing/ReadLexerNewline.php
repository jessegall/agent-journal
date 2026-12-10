<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipes\Lexing;

use App\Bus\Contracts\Pipe;
use App\Processes\Grammar\Syntax\LexerCursor;
use App\Shell\Enums\TokenType;

/**
 * Emits the newline and reads the here-documents named on that line.
 *
 * @deprecated
 */
final readonly class ReadLexerNewline implements Pipe
{
    public function __construct(private ReadHereDocumentBody $documents) {}

    public function handle(LexerCursor $cursor): LexerCursor
    {
        $cursor->emit(TokenType::Newline, $cursor->position, $cursor->position + 1);
        $cursor->position++;

        return $this->documents->handle($cursor);
    }
}
