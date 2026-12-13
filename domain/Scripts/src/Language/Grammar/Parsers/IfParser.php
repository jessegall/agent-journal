<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Parsers;

use Domain\Scripts\Language\Grammar\Nodes\IfNode;
use Domain\Scripts\Language\Grammar\Nodes\StatementNode;
use Domain\Scripts\Language\Grammar\ParseCursor;
use Domain\Scripts\Language\Lexing\SourcePosition;
use Override;

/**
 * Parses IF with its condition, its statements, the ones after ELSE, and its END.
 */
final readonly class IfParser implements StatementTypeParser
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function parse(ParseCursor $cursor, SourcePosition $position): StatementNode
    {
        $cursor->enter();

        $conditionText = $cursor->restOfLine();
        $condition = $cursor->condition();
        $then = $cursor->statements();
        $otherwise = $this->otherwise($cursor);

        $cursor->close('IF', $position);

        $cursor->leave();

        return new IfNode($condition, $conditionText, $then, $otherwise, $position);
    }

    /**
     * The statements after an ELSE; none without one.
     *
     * @return list<StatementNode>
     */
    private function otherwise(ParseCursor $cursor): array
    {
        if (! $cursor->accept('ELSE')) {
            return [];
        }

        $cursor->takeRestOfLine();

        return $cursor->statements();
    }
}
