<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Parsers;

use Domain\Scripts\Language\Grammar\Nodes\AndNode;
use Domain\Scripts\Language\Grammar\Nodes\ComparisonNode;
use Domain\Scripts\Language\Grammar\Nodes\ConditionNode;
use Domain\Scripts\Language\Grammar\Nodes\NotNode;
use Domain\Scripts\Language\Grammar\Nodes\OrNode;
use Domain\Scripts\Language\Grammar\ParseCursor;

/**
 * Parses a condition: comparisons and fields joined by OR, then AND, then NOT, with parentheses around what belongs
 * together. It takes the rest of its line.
 */
final readonly class ConditionParser
{
    /**
     * Parses the condition at the cursor.
     */
    public function parse(ParseCursor $cursor): ConditionNode
    {
        $condition = $this->alternatives($cursor);

        if (! $cursor->isAtLineEnd()) {
            $cursor->refuse(__('scripts.language.grammar.parsers.condition.parse.refuse', ['cursor' => $cursor->text()]));
        }

        return $condition;
    }

    /**
     * Parses conditions joined by OR.
     */
    private function alternatives(ParseCursor $cursor): ConditionNode
    {
        $conditions = [$this->requirements($cursor)];

        while ($cursor->accept('OR')) {
            $conditions[] = $this->requirements($cursor);
        }

        return OrNode::of($conditions);
    }

    /**
     * Parses conditions joined by AND.
     */
    private function requirements(ParseCursor $cursor): ConditionNode
    {
        $conditions = [$this->term($cursor)];

        while ($cursor->accept('AND')) {
            $conditions[] = $this->term($cursor);
        }

        return AndNode::of($conditions);
    }

    /**
     * Parses a negation, a condition in parentheses or a comparison.
     */
    private function term(ParseCursor $cursor): ConditionNode
    {
        if ($cursor->accept('NOT')) {
            return new NotNode($this->term($cursor));
        }

        if (! $cursor->accept('(')) {
            return $this->comparison($cursor);
        }

        $condition = $this->alternatives($cursor);

        $cursor->expect(')', __('scripts.language.grammar.parsers.condition.term.expect'));

        return $condition;
    }

    /**
     * Parses an operand, and what it is compared with when an operator follows.
     */
    private function comparison(ParseCursor $cursor): ConditionNode
    {
        $left = $cursor->operand();

        if (! $cursor->isAt('==', '!=')) {
            return $left;
        }

        $operator = $cursor->next();

        return new ComparisonNode($left, $operator->is('=='), $cursor->operand());
    }
}
