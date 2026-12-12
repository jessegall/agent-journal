<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Parsers;

use Domain\Scripts\Language\Grammar\Nodes\StatementNode;
use Domain\Scripts\Language\Grammar\ParseCursor;
use Domain\Scripts\Language\Lexing\SourcePosition;

/**
 * Parses one type of statement, whose keyword was read already.
 */
interface StatementTypeParser
{
    /**
     * Parses the statement whose keyword stands at the position, from what follows it.
     */
    public function parse(ParseCursor $cursor, SourcePosition $position): StatementNode;
}
