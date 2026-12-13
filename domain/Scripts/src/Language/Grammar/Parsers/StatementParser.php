<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Parsers;

use Domain\Scripts\Language\Grammar\Nodes\StatementNode;
use Domain\Scripts\Language\Grammar\ParseCursor;

/**
 * Parses a statement with the parser of its type, which its keyword names.
 */
final readonly class StatementParser
{
    /**
     * @var array<string, StatementTypeParser>
     */
    private array $types;

    public function __construct()
    {
        $this->types = [
            'IF' => new IfParser(),
            'YIELD' => new YieldParser(),
            'REQUIRE' => new RequireParser(),
            'DISPATCH' => new DispatchParser(),
            'RUN' => new RunParser(),
        ];
    }

    /**
     * Parses the statement at the cursor.
     */
    public function parse(ParseCursor $cursor): StatementNode
    {
        $position = $cursor->here();
        $type = $this->types[$cursor->text()] ?? $cursor->refuse(__('scripts.language.grammar.parsers.statement.parse.refuse'));

        $cursor->next();

        return $type->parse($cursor, $position);
    }
}
