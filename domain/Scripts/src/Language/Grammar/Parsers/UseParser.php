<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Parsers;

use Domain\Scripts\Keywords\UseKeyword;
use Domain\Scripts\Language\Grammar\ParseCursor;
use Domain\Scripts\Language\Lexing\ScriptTokenType;
use Domain\Scripts\Nodes\UseNode;

/**
 * Parses USE with the group it names, alone on its line.
 */
final readonly class UseParser
{
    /**
     * Parses the USE at the cursor.
     */
    public function parse(ParseCursor $cursor): UseNode
    {
        $position = $cursor->here();
        $reason = __('scripts.language.grammar.parsers.use_parser.takes_group');

        $cursor->expect(UseKeyword::words(), $reason);

        if (! $cursor->isAtType(ScriptTokenType::Name)) {
            $cursor->refuse($reason);
        }

        $group = $cursor->next()->text;

        $cursor->expectLineEnd($reason);

        return new UseNode($group, $position->line);
    }
}
