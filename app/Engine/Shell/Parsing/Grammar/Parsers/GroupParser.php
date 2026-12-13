<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Grammar\Parsers;

use App\Engine\Shell\Parsing\Grammar\Nodes\CompoundNode;
use App\Engine\Shell\Parsing\Grammar\Nodes\Node;
use App\Engine\Shell\Parsing\Grammar\ParseCursor;
use Override;

/**
 * Parses a group: a command list between { and }, and the redirects after it.
 */
final readonly class GroupParser implements CommandTypeParser
{
    #[Override]
    public function starts(ParseCursor $cursor): bool
    {
        return $cursor->isAtKeyword('{');
    }

    #[Override]
    public function parse(ParseCursor $cursor): Node
    {
        $cursor->enter();

        $cursor->expectKeyword('{');

        $body = $cursor->nonEmptyCommandList();

        $cursor->expectKeyword('}');

        $cursor->leave();

        return CompoundNode::from(['body' => $body, 'isSubshell' => false, 'redirects' => $cursor->redirects()]);
    }
}
