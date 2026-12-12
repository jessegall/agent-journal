<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\TokenReaders;

use App\Engine\Shell\Parsing\Lexing\LexingCursor;
use App\Engine\Shell\Parsing\Lexing\Tokens\CommentToken;
use App\Engine\Shell\Parsing\Lexing\Tokens\Token;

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

        return CommentToken::from(['sourceSpan' => $cursor->spanFrom($start)]);
    }
}
