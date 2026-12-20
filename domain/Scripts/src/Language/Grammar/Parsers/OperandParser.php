<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Parsers;

use Domain\Scripts\Attributes\Condition;
use Domain\Scripts\Enums\ScriptGrammarWord;
use Domain\Scripts\Language\Grammar\Nodes\DifferenceNode;
use Domain\Scripts\Language\Grammar\Nodes\FieldNode;
use Domain\Scripts\Language\Grammar\Nodes\ListNode;
use Domain\Scripts\Language\Grammar\Nodes\LiteralNode;
use Domain\Scripts\Language\Grammar\Nodes\OperandNode;
use Domain\Scripts\Language\Grammar\Nodes\SumNode;
use Domain\Scripts\Language\Grammar\ParseCursor;
use Domain\Scripts\Language\Lexing\ScriptToken;
use Domain\Scripts\Language\Lexing\ScriptTokenType;
use Domain\Scripts\Language\ScriptRegistry;

/**
 * Parses a value, a field or a list of values in parentheses.
 */
final readonly class OperandParser
{
    /**
     * The joining words.
     */
    private const array JOINING_WORDS = [
        ScriptGrammarWord::And->value,
        ScriptGrammarWord::Or->value,
        ScriptGrammarWord::Not->value,
    ];

    public function __construct(private ScriptRegistry $registry) {}

    /**
     * Parses the operand at the cursor.
     */
    public function parse(ParseCursor $cursor): OperandNode
    {
        $operand = $this->single($cursor);

        while ($cursor->isAt('+') || $cursor->isAt('-')) {
            $operand = $this->arithmetic($cursor, $operand);
        }

        return $operand;
    }

    /**
     * The operand added to or taken from the one before it.
     */
    private function arithmetic(ParseCursor $cursor, OperandNode $left): OperandNode
    {
        if ($cursor->accept('+')) {
            return SumNode::of($left, $this->single($cursor));
        }

        $cursor->next();

        return DifferenceNode::of($left, $this->single($cursor));
    }

    /**
     * One operand: a list, a field or a value written out.
     */
    private function single(ParseCursor $cursor): OperandNode
    {
        if ($cursor->isAt('(')) {
            return $this->list($cursor);
        }

        $this->refuseWhatIsNoOperand($cursor);

        $token = $cursor->next();

        if ($token->type->is(ScriptTokenType::Name)) {
            return FieldNode::of(explode('.', $token->text), $cursor->positionOf($token));
        }

        return $this->literal($cursor, $token);
    }

    /**
     * The values in parentheses, with a comma after each but the last.
     */
    private function list(ParseCursor $cursor): ListNode
    {
        $position = $cursor->here();
        $values = [];

        $cursor->expect('(', __('scripts.language.grammar.parsers.operand.parse.refuse'));

        while (! $cursor->isAt(')')) {
            $values[] = $this->single($cursor);

            if (! $cursor->accept(',')) {
                break;
            }
        }

        $cursor->expect(')', __('scripts.language.grammar.parsers.operand.list.close'));

        return ListNode::of($values, $position);
    }

    /**
     * Refuses what cannot start an operand: the end of the line, a symbol, a joining word, or a later word of a condition.
     */
    private function refuseWhatIsNoOperand(ParseCursor $cursor): void
    {
        if ($this->isMissing($cursor)) {
            $cursor->refuse(__('scripts.language.grammar.parsers.operand.parse.refuse'));
        }

        $this->refuseFollowingWord($cursor);
    }

    /**
     * Refuses a word that only follows another word of a condition, such as EMPTY without IS before it.
     */
    private function refuseFollowingWord(ParseCursor $cursor): void
    {
        foreach ($cursor->text() as $word) {
            $this->refuseLaterWord($cursor, $word);
        }
    }

    /**
     * Refuses the word when it is a later word of a condition, naming the words that stand before it.
     */
    private function refuseLaterWord(ParseCursor $cursor, string $word): void
    {
        $before = [];

        foreach ($this->registry->conditions() as $condition) {
            $words = Condition::of($condition)->words;
            $position = array_search($word, $words, true);
            $isLaterWord = is_int($position) && $position > 0;

            if ($isLaterWord) {
                $before[] = implode(' ', array_slice($words, 0, $position));
            }
        }

        if ($before !== []) {
            $cursor->refuse(__('scripts.language.grammar.parsers.operand.following_word', [
                'word' => $word,
                'before' => implode(' or ', array_unique($before)),
            ]));
        }
    }

    /**
     * The value the token writes, refusing one that writes none.
     */
    private function literal(ParseCursor $cursor, ScriptToken $token): LiteralNode
    {
        if (! $token->isValue()) {
            $cursor->refuse(__('scripts.language.grammar.parsers.operand.literal.refuse', ['token' => $token->text]));
        }

        return LiteralNode::of($token, $cursor->positionOf($token));
    }

    /**
     * Whether something else than an operand follows.
     */
    private function isMissing(ParseCursor $cursor): bool
    {
        $isOperator = $cursor->isAtType(ScriptTokenType::Symbol) || $cursor->isAt(...self::JOINING_WORDS);

        return $cursor->isAtLineEnd() || $isOperator;
    }
}
