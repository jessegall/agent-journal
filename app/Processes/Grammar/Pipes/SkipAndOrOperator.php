<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipes;

use App\Bus\Contracts\Pipe;
use App\Processes\Grammar\AndOrChain;
use App\Processes\Grammar\AndOrLink;
use App\Shell\Enums\NodeType;
use App\Shell\Enums\TokenType;

/**
 * Steps past the && or || of an and-or chain, and the newlines and comments after it.
 *
 * @deprecated
 */
final readonly class SkipAndOrOperator implements Pipe
{
    public function handle(AndOrChain $chain): AndOrLink
    {
        $cursor = $chain->toParse->cursor();
        $type = $cursor->is(TokenType::AndIf) ? NodeType::AndList : NodeType::OrList;
        $cursor->advance();
        $cursor->skip(TokenType::Newline, TokenType::Comment);

        return $chain->linkedBy($type);
    }
}
