<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Grammar\Parsers;

use App\Engine\Shell\Parsing\Enums\Join;
use App\Engine\Shell\Parsing\Enums\Operator;
use App\Engine\Shell\Parsing\Grammar\Nodes\CommandListNode;
use App\Engine\Shell\Parsing\Grammar\Nodes\NodeSequence;
use App\Engine\Shell\Parsing\Grammar\ParseCursor;

/**
 * Parses a command list: and-or chains separated by ;, & or newlines, up to the end or what closes the list.
 */
final readonly class CommandListParser
{
    /**
     * Parses the command list at the cursor.
     */
    public function parse(ParseCursor $cursor): CommandListNode
    {
        $cursor->skipLineBreaks();

        $items = $this->readItems($cursor);

        return CommandListNode::from(['items' => $items->withLastJoinFromOutside()]);
    }

    /**
     * The and-or chains of the list, each with the separator after it.
     */
    private function readItems(ParseCursor $cursor): NodeSequence
    {
        $nodes = [];
        $joins = [];

        while (! $cursor->isAtListEnd()) {
            $nodes[] = $cursor->andOr();

            $separator = $cursor->acceptJoin(Operator::Semicolon, Operator::Ampersand, Operator::Newline);

            $joins[] = $separator->getOrElse(Join::End);

            $cursor->skipLineBreaks();

            if ($separator->isEmpty()) {
                break;
            }
        }

        return NodeSequence::from(['nodes' => $nodes, 'joins' => $joins]);
    }
}
