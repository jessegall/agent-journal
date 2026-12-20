<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Parsers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Scripts\Attributes\Condition;
use Domain\Scripts\Contracts\ScriptComparison;
use Domain\Scripts\Contracts\ScriptCondition;
use Domain\Scripts\Contracts\ScriptPredicate;
use Domain\Scripts\Enums\ScriptGrammarWord;
use Domain\Scripts\Language\Grammar\Nodes\AndNode;
use Domain\Scripts\Language\Grammar\Nodes\ComparisonNode;
use Domain\Scripts\Language\Grammar\Nodes\ConditionNode;
use Domain\Scripts\Language\Grammar\Nodes\NotNode;
use Domain\Scripts\Language\Grammar\Nodes\OperandNode;
use Domain\Scripts\Language\Grammar\Nodes\OrNode;
use Domain\Scripts\Language\Grammar\Nodes\PredicateNode;
use Domain\Scripts\Language\Grammar\ParseCursor;
use Domain\Scripts\Language\ScriptRegistry;
use LogicException;

/**
 * Parses a condition: comparisons, questions and fields joined by OR, then AND, then NOT, with parentheses around what
 * belongs together, as deep as the writer likes. It takes the rest of its line.
 */
final readonly class ConditionParser
{
    public function __construct(private ScriptRegistry $registry) {}

    /**
     * Parses the condition at the cursor.
     */
    public function parse(ParseCursor $cursor): ConditionNode
    {
        $condition = $this->alternatives($cursor);

        if (! $cursor->isAtLineEnd()) {
            foreach ($cursor->text() as $text) {
                $cursor->refuse(__('scripts.language.grammar.parsers.condition.parse.refuse', ['cursor' => $text]));
            }
        }

        return $condition;
    }

    /**
     * Parses conditions joined by OR.
     */
    private function alternatives(ParseCursor $cursor): ConditionNode
    {
        $conditions = [$this->requirements($cursor)];

        while ($cursor->accept(ScriptGrammarWord::Or->value)) {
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

        while ($cursor->accept(ScriptGrammarWord::And->value)) {
            $conditions[] = $this->term($cursor);
        }

        return AndNode::of($conditions);
    }

    /**
     * Parses a negation, a condition in parentheses or a comparison.
     */
    private function term(ParseCursor $cursor): ConditionNode
    {
        if ($cursor->accept(ScriptGrammarWord::Not->value)) {
            return NotNode::of($this->term($cursor));
        }

        if (! $cursor->accept('(')) {
            return $this->comparison($cursor);
        }

        $condition = $this->alternatives($cursor);

        $cursor->expect(')', __('scripts.language.grammar.parsers.condition.term.expect'));

        return $condition;
    }

    /**
     * Parses an operand, and the comparison or question that follows it, if any.
     */
    private function comparison(ParseCursor $cursor): ConditionNode
    {
        $left = $cursor->operand();

        foreach ($this->conditionAt($cursor) as $condition) {
            $cursor->expectWords(Condition::of($condition)->phrase);

            return $this->conditionOf($left, $condition, $cursor);
        }

        return $left;
    }

    /**
     * The node of the condition on the operand: a question about it, or a comparison with the operand after the words.
     */
    private function conditionOf(OperandNode $left, ScriptCondition $condition, ParseCursor $cursor): ConditionNode
    {
        if ($condition instanceof ScriptPredicate) {
            return PredicateNode::of($left, $condition);
        }

        if (! $condition instanceof ScriptComparison) {
            throw new LogicException('A script condition is a comparison or a predicate: '.$condition::class);
        }

        return ComparisonNode::of($left, $condition, $cursor->operand());
    }

    /**
     * The comparison or question whose words stand at the cursor, the one of most words when several do; none when no
     * condition starts there, and refused when the first word of one stands there without the words that follow it.
     *
     * @param  ParseCursor  $cursor
     * @return Option<ScriptCondition>
     */
    private function conditionAt(ParseCursor $cursor): Option
    {
        $conditions = $this->registry->conditions();

        $matching = array_filter(
            $conditions,
            static fn (ScriptCondition $condition): bool => $cursor->isAtWords(Condition::of($condition)->phrase),
        );

        usort(
            $matching,
            static fn (
                ScriptCondition $first,
                ScriptCondition $second,
            ): int => count(Condition::of($second)->words) <=> count(Condition::of($first)->words),
        );

        if ($matching !== []) {
            return new Some($matching[0]);
        }

        foreach ($cursor->text() as $word) {
            $started = array_filter(
                $conditions,
                static fn (ScriptCondition $condition): bool => Condition::of($condition)->words[0] === $word,
            );

            $nextWords = array_map(self::nextWordOf(...), $started);

            if ($started !== []) {
                $cursor->refuse(__('scripts.language.grammar.parsers.condition.next_words', [
                    'word' => $word,
                    'next' => implode(' or ', $nextWords),
                ]));
            }
        }

        return None::create();
    }

    /**
     * The word that follows the first word of a condition.
     */
    private static function nextWordOf(ScriptCondition $condition): string
    {
        $following = array_slice(Condition::of($condition)->words, 1, 1);

        return implode($following);
    }
}
