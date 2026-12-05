<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipes;

use App\Bus\Contracts\Pipe;
use App\Processes\Grammar\Unparsed\UnparsedWord;
use App\Shell\Enums\TokenType;
use App\Shell\Enums\WordPlace;

/**
 * A word ending in = with a ( after it starts an array assignment, which makes its command unsupported.
 */
final readonly class RefuseArrayAssignment implements Pipe
{
    public function handle(UnparsedWord $toParse): UnparsedWord
    {
        $isArray = $toParse->cursor()->isNext(1, TokenType::OpenParenthesis) && $toParse->word->isArrayName();

        if ($isArray) {
            return $toParse->placedAs(WordPlace::ArrayAssignment);
        }

        return $toParse;
    }
}
