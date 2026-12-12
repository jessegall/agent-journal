<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Lexing\TokenReaders;

use App\Engine\Shell\Lines\Lexing\LexingCursor;
use App\Engine\Shell\Lines\Lexing\Tokens\CommentToken;
use App\Engine\Shell\Lines\Lexing\Tokens\Token;

/**
 * Reads a comment: a # where an argument could start, up to the end of the line.
 */
final readonly class CommentReader implements TokenReader
{
    public function reads(LexingCursor $cursor): bool
    {
        return $cursor->peek() === '#';
    }

    public function read(LexingCursor $cursor): Token
    {
        $start = $cursor->position();
        $cursor->moveTo($cursor->lineEnd());

        return new CommentToken($cursor->spanFrom($start));
    }
}
