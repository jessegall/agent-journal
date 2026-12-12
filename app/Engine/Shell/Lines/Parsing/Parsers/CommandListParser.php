<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Parsing\Parsers;

use App\Engine\Shell\Lines\Enums\Join;
use App\Engine\Shell\Lines\Enums\Operator;
use App\Engine\Shell\Lines\Parsing\Nodes\CommandListNode;
use App\Engine\Shell\Lines\Parsing\Nodes\NodeSequence;
use App\Engine\Shell\Lines\Parsing\ParseCursor;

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

        return new CommandListNode($items->withLastJoinFromOutside());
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

        return new NodeSequence($nodes, $joins);
    }
}
