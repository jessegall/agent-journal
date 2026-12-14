<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Parsers;

use Domain\Scripts\Keywords\OnKeyword;
use Domain\Scripts\Language\Grammar\Nodes\HandlerNode;
use Domain\Scripts\Language\Grammar\ParseCursor;
use Domain\Scripts\Language\Lexing\ScriptTokenType;
use PhpOption\None;

/**
 * Parses ON with the name of a trigger, its statements and its END. The script finds the trigger the name stands for
 * after reading every USE.
 */
final readonly class HandlerParser
{
    /**
     * Parses the handler at the cursor.
     */
    public function parse(ParseCursor $cursor): HandlerNode
    {
        $position = $cursor->here();
        $reason = __('scripts.language.grammar.parsers.handler.begins_with_on');

        $cursor->expect(OnKeyword::words(), $reason);

        $triggerName = $this->triggerName($cursor, $reason);
        $statements = $cursor->statements();
        $endLine = $cursor->close(OnKeyword::words(), $position);

        return HandlerNode::of(
            $triggerName,
            None::create(),
            $statements,
            $position,
            $endLine,
            $position->line,
        );
    }

    /**
     * The name of the trigger, alone on the rest of the line.
     */
    private function triggerName(ParseCursor $cursor, string $reason): string
    {
        if (! $cursor->isAtType(ScriptTokenType::Name)) {
            $cursor->refuse($reason);
        }

        $name = $cursor->next()->text;

        $cursor->expectLineEnd($reason);

        return $name;
    }
}
