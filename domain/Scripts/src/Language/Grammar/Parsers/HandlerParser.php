<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Parsers;

use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Enums\ScriptGrammarWord;
use Domain\Scripts\Keywords\OnKeyword;
use Domain\Scripts\Language\Grammar\Nodes\HandlerNode;
use Domain\Scripts\Language\Grammar\ParseCursor;

/**
 * Parses ON with the name of a trigger, its statements and its END. The script finds the trigger the name stands for
 * after reading every USE.
 */
final readonly class HandlerParser
{
    /**
     * The word that names the value of a handler: ON StopRequested AS hook.
     */
    public const string AS_WORD = ScriptGrammarWord::As->value;

    /**
     * Parses the handler at the cursor.
     */
    public function parse(ParseCursor $cursor): HandlerNode
    {
        $position = $cursor->here();
        $triggerName = self::triggerNameAt($cursor);
        $valuesName = self::valuesNameAt($cursor, $triggerName);
        $statements = $cursor->statements();
        $endLine = $cursor->close(Keyword::of(OnKeyword::class)->words, $position);

        return HandlerNode::of(
            $triggerName,
            $valuesName,
            $statements,
            $position,
            $endLine,
            $position->line,
        );
    }

    /**
     * The name of the trigger, after the words a handler begins with.
     */
    private static function triggerNameAt(ParseCursor $cursor): string
    {
        $reason = __('scripts.language.grammar.parsers.handler.begins_with_on');

        $cursor->expect(Keyword::of(OnKeyword::class)->words, $reason);

        return $cursor->expectName($reason);
    }

    /**
     * The name the handler gives the trigger's values, at the end of its first line.
     */
    private static function valuesNameAt(ParseCursor $cursor, string $triggerName): string
    {
        $reason = __('scripts.language.grammar.parsers.handler.names_its_value', ['trigger' => $triggerName]);

        $cursor->expect(self::AS_WORD, $reason);

        $valuesName = $cursor->expectName($reason);

        $cursor->expectLineEnd($reason);

        return $valuesName;
    }
}
