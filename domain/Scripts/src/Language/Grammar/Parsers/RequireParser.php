<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Parsers;

use Domain\Scripts\Language\Grammar\Nodes\RequireNode;
use Domain\Scripts\Language\Grammar\Nodes\StatementNode;
use Domain\Scripts\Language\Grammar\ParseCursor;
use Domain\Scripts\Language\Lexing\SourcePosition;
use Override;

/**
 * Parses REQUIRE with its condition.
 */
final readonly class RequireParser implements StatementTypeParser
{
    #[Override]
    public function parse(ParseCursor $cursor, SourcePosition $position): StatementNode
    {
        $conditionText = $cursor->restOfLine();

        return new RequireNode($cursor->condition(), $conditionText, $position);
    }
}
