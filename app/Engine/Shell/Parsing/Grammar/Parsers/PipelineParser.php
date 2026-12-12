<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Grammar\Parsers;

use App\Engine\Shell\Parsing\Enums\Operator;
use App\Engine\Shell\Parsing\Grammar\Nodes\Node;
use App\Engine\Shell\Parsing\Grammar\Nodes\PipelineNode;
use App\Engine\Shell\Parsing\Grammar\ParseCursor;

/**
 * Parses a pipeline: an optional !, then commands joined by | or |&, with line breaks allowed after each pipe.
 */
final readonly class PipelineParser
{
    /**
     * Parses the pipeline at the cursor; a single command that is not negated is given as it is.
     */
    public function parse(ParseCursor $cursor): Node
    {
        $isNegated = $cursor->acceptKeyword('!')->isDefined();
        $items = $cursor->joined($cursor->command(...), Operator::Pipe, Operator::PipeWithErrors);

        return PipelineNode::of($items, $isNegated);
    }
}
