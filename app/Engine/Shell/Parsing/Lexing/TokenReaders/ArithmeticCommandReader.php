<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\TokenReaders;

use App\Engine\Parsing\Token;
use App\Engine\Shell\Parsing\Lexing\LexingCursor;
use App\Engine\Shell\Parsing\Lexing\Tokens\ArithmeticCommandToken;
use Override;

/**
 * Reads an arithmetic command, from its (( to its matching )).
 */
final readonly class ArithmeticCommandReader implements TokenReader
{
    #[Override]
    public function reads(LexingCursor $cursor): bool
    {
        return $cursor->startsWith('((');
    }

    #[Override]
    public function read(LexingCursor $cursor): Token
    {
        $start = $cursor->position();

        $cursor->skipBracketed('(', ')', $start, 'The arithmetic command opened here is never closed.');

        return ArithmeticCommandToken::from(['sourceSpan' => $cursor->spanFrom($start)]);
    }
}
