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
     * The word that names the value of a handler: ON StopRequested AS hook.
     */
    public const string AS_WORD = 'AS';

    /**
     * Parses the handler at the cursor.
     */
    public function parse(ParseCursor $cursor): HandlerNode
    {
        $position = $cursor->here();
        $reason = __('scripts.language.grammar.parsers.handler.begins_with_on');

        $cursor->expect(OnKeyword::words(), $reason);

        $triggerName = $this->nameAt($cursor, $reason);
        $asReason = __('scripts.language.grammar.parsers.handler.names_its_value', ['trigger' => $triggerName]);

        $cursor->expect(self::AS_WORD, $asReason);

        $valuesName = $this->nameAt($cursor, $asReason);

        $cursor->expectLineEnd($asReason);

        $statements = $cursor->statements();
        $endLine = $cursor->close(OnKeyword::words(), $position);

        return HandlerNode::of(
            $triggerName,
            $valuesName,
            None::create(),
            $statements,
            $position,
            $endLine,
            $position->line,
        );
    }

    /**
     * The name at the cursor, refused for anything else.
     */
    private function nameAt(ParseCursor $cursor, string $reason): string
    {
        if (! $cursor->isAtType(ScriptTokenType::Name)) {
            $cursor->refuse($reason);
        }

        return $cursor->next()->text;
    }
}
