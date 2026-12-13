<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\TokenReaders;

use App\Engine\Parsing\Token;
use App\Engine\Shell\Parsing\Lexing\LexingCursor;
use App\Engine\Shell\Parsing\Lexing\Tokens\CommentToken;
use Override;

/**
 * Reads a comment: a # where an argument could start, up to the end of the line.
 */
final readonly class CommentReader implements TokenReader
{
    #[Override]
    public function reads(LexingCursor $cursor): bool
    {
        return $cursor->peek() === '#';
    }

    #[Override]
    public function read(LexingCursor $cursor): Token
    {
        $start = $cursor->position();

        $cursor->moveTo($cursor->lineEnd());

        return CommentToken::from(['sourceSpan' => $cursor->spanFrom($start)]);
    }
}
