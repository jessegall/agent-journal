<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Parsing\Parsers;

use App\Engine\Shell\Lines\Enums\Operator;
use App\Engine\Shell\Lines\Parsing\Nodes\CompoundNode;
use App\Engine\Shell\Lines\Parsing\Nodes\Node;
use App\Engine\Shell\Lines\Parsing\ParseCursor;

/**
 * Parses a subshell: a command list between ( and ), and the redirects after it.
 */
final readonly class SubshellParser implements CommandTypeParser
{
    public function starts(ParseCursor $cursor): bool
    {
        return $cursor->isAt(Operator::OpenParenthesis);
    }

    public function parse(ParseCursor $cursor): Node
    {
        $cursor->enter();
        $cursor->expect(Operator::OpenParenthesis);
        $body = $cursor->nonEmptyCommandList();
        $cursor->expect(Operator::CloseParenthesis);
        $cursor->leave();

        return new CompoundNode($body, true, $cursor->redirects());
    }
}
