<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Parsing\Parsers;

use App\Engine\Shell\Lines\Parsing\Nodes\CompoundNode;
use App\Engine\Shell\Lines\Parsing\Nodes\Node;
use App\Engine\Shell\Lines\Parsing\ParseCursor;

/**
 * Parses a group: a command list between { and }, and the redirects after it.
 */
final readonly class GroupParser implements CommandTypeParser
{
    public function starts(ParseCursor $cursor): bool
    {
        return $cursor->isAtKeyword('{');
    }

    public function parse(ParseCursor $cursor): Node
    {
        $cursor->enter();
        $cursor->expectKeyword('{');
        $body = $cursor->nonEmptyCommandList();
        $cursor->expectKeyword('}');
        $cursor->leave();

        return new CompoundNode($body, false, $cursor->redirects());
    }
}
