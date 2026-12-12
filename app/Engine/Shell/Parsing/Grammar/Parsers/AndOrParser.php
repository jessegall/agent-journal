<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Grammar\Parsers;

use App\Engine\Shell\Parsing\Enums\Operator;
use App\Engine\Shell\Parsing\Grammar\Nodes\AndOrNode;
use App\Engine\Shell\Parsing\Grammar\Nodes\Node;
use App\Engine\Shell\Parsing\Grammar\ParseCursor;

/**
 * Parses an and-or chain: pipelines joined by && and ||, with line breaks allowed after each operator.
 */
final readonly class AndOrParser
{
    /**
     * Parses the and-or chain at the cursor; a single pipeline is given as it is.
     */
    public function parse(ParseCursor $cursor): Node
    {
        $items = $cursor->joined($cursor->pipeline(...), Operator::AndIf, Operator::OrIf);

        return AndOrNode::of($items);
    }
}
