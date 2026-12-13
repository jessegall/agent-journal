<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Grammar\Parsers;

use App\Engine\Shell\Parsing\Enums\Operator;
use App\Engine\Shell\Parsing\Grammar\Nodes\CompoundNode;
use App\Engine\Shell\Parsing\Grammar\Nodes\Node;
use App\Engine\Shell\Parsing\Grammar\ParseCursor;
use Override;

/**
 * Parses a subshell: a command list between ( and ), and the redirects after it.
 */
final readonly class SubshellParser implements CommandTypeParser
{
    #[Override]
    public function starts(ParseCursor $cursor): bool
    {
        return $cursor->isAt(Operator::OpenParenthesis);
    }

    #[Override]
    public function parse(ParseCursor $cursor): Node
    {
        $cursor->enter();

        $cursor->expect(Operator::OpenParenthesis);

        $body = $cursor->nonEmptyCommandList();

        $cursor->expect(Operator::CloseParenthesis);

        $cursor->leave();

        return CompoundNode::from(['body' => $body, 'isSubshell' => true, 'redirects' => $cursor->redirects()]);
    }
}
