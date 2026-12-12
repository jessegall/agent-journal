<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Records\Attributes\DecodesAnyJson;
use Domain\Scripts\Language\Nodes\AllOf;
use Domain\Scripts\Language\Nodes\AnyOf;
use Domain\Scripts\Language\Nodes\Comparison;
use Domain\Scripts\Language\Nodes\Condition;
use Domain\Scripts\Language\Nodes\Negation;
use Domain\Scripts\Language\Nodes\Operand;
use Domain\Scripts\Language\Nodes\TruthyValidate;

/**
 * Parses a condition: comparisons with == and !=, an operand alone, joined with AND and OR, negated with Negation and
 * grouped with parentheses. AND binds before OR, and Negation before both.
 */
final class ConditionParser
{
    private const string TOKENS = '~\s*("(?:[^"\\\\]|\\\\.)*"|==|!=|\(|\)|[^\s()=!]+)~A';

    private const int TOKEN_LIMIT = 200;

    /**
     * @var list<string>
     */
    private array $tokens = [];

    private int $position = 0;

    private function __construct(private readonly int $line) {}

    /**
     * The condition a text on the script line writes.
     */
    public static function parse(string $text, int $line): Condition
    {
        $parser = new self($line);
        $parser->tokens = $parser->tokensOf($text);
        $condition = $parser->anyOf();

        if ($parser->current() !== '') {
            throw ScriptSyntaxError::at($line, "Unexpected {$parser->current()} in the condition.");
        }

        return $condition;
    }

    /**
     * An operand as DISPATCH's values are written: a literal or a field path.
     */
    public static function operand(string $text, int $line): Operand
    {
        return new self($line)->operandOf(trim($text));
    }

    /**
     * Parses conditions joined by OR.
     */
    private function anyOf(): Condition
    {
        $conditions = [$this->allOf()];

        while ($this->current() === 'OR') {
            $this->position++;
            $conditions[] = $this->allOf();
        }

        if ($this->isSingle($conditions)) {
            return $conditions[0];
        }

        return new AnyOf($conditions);
    }

    /**
     * Parses conditions joined by AND.
     */
    private function allOf(): Condition
    {
        $conditions = [$this->term()];

        while ($this->current() === 'AND') {
            $this->position++;
            $conditions[] = $this->term();
        }

        if ($this->isSingle($conditions)) {
            return $conditions[0];
        }

        return new AllOf($conditions);
    }

    /**
     * Parses a negation, a condition in parentheses or a comparison.
     */
    private function term(): Condition
    {
        if ($this->current() === 'NOT') {
            $this->position++;

            return new Negation($this->term());
        }

        if ($this->current() === '(') {
            $this->position++;
            $condition = $this->anyOf();
            $this->expect(')');

            return $condition;
        }

        return $this->comparison();
    }

    /**
     * Parses an operand, and a comparison with a second one when an operator follows.
     */
    private function comparison(): Condition
    {
        $left = $this->nextOperand();
        $operator = $this->current();

        if ($this->isNotComparison($operator)) {
            return new TruthyValidate($left);
        }

        $this->position++;

        return new Comparison($left, $operator === '==', $this->nextOperand());
    }

    /**
     * Parses the operand at the current token and advances.
     */
    private function nextOperand(): Operand
    {
        $token = $this->current();

        if ($this->isEndOfOperand($token)) {
            throw ScriptSyntaxError::at($this->line, 'Expected a value or a field.');
        }

        $this->position++;

        return $this->operandOf($token);
    }

    /**
     * The operand a token writes: a field path or a literal.
     */
    #[DecodesAnyJson]
    private function operandOf(string $token): Operand
    {
        if ($this->isFieldPath($token)) {
            return Operand::field(explode('.', $token));
        }

        if (! json_validate($token)) {
            throw ScriptSyntaxError::at($this->line, "{$token} is not a value or a field.");
        }

        return Operand::literal(json_decode($token, true));
    }

    /**
     * Consumes the current token; fails when another token is there.
     */
    private function expect(string $token): void
    {
        if ($this->isNotCurrent($token)) {
            throw ScriptSyntaxError::at($this->line, "Expected {$token}.");
        }

        $this->position++;
    }

    /**
     * The token being read, or an empty text at the end.
     */
    private function current(): string
    {
        return $this->tokens[$this->position];
    }

    /**
     * The tokens of the condition text, ending with an empty token that stands for the end of the text.
     *
     * @return non-empty-list<string>
     */
    private function tokensOf(string $text): array
    {
        $tokens = [];
        $offset = 0;
        $length = strlen($text);

        while ($offset < $length && trim(substr($text, $offset)) !== '') {
            $matched = preg_match(self::TOKENS, $text, $match, 0, $offset);

            if ($matched !== 1) {
                throw ScriptSyntaxError::at($this->line, 'The condition cannot be read.');
            }

            $tokens[] = $match[1];
            $offset += strlen($match[0]);
        }

        if ($this->isEmptyOrOverLimit($tokens)) {
            throw ScriptSyntaxError::at($this->line, 'A condition holds one to 200 parts.');
        }

        return [
            ...$tokens,
            '',
        ];
    }

    /**
     * Whether the list holds exactly one condition.
     *
     * @param  array<array-key, mixed>  $conditions
     * @return bool
     */
    private function isSingle(array $conditions): bool
    {
        return count($conditions) === 1;
    }

    /**
     * Whether the operator is neither equal nor different.
     */
    private function isNotComparison(string $operator): bool
    {
        return $operator !== '==' && $operator !== '!=';
    }

    /**
     * Whether the token is empty or an operator or a bracket.
     *
     * @phpstan-assert-if-false !='' $token
     *
     * @return bool
     */
    private function isEndOfOperand(string $token): bool
    {
        return $token === '' || in_array($token, ['(', ')', '==', '!=', 'AND', 'OR', 'NOT'], true);
    }

    /**
     * Whether the token is a dotted field path and no keyword.
     */
    private function isFieldPath(string $token): bool
    {
        return preg_match('~^[A-Za-z_]\w*(\.\w+)*$~D', $token) === 1 && ! in_array($token, [
            'true',
            'false',
            'null',
        ], true);
    }

    /**
     * Whether the current token is not the expected one.
     */
    private function isNotCurrent(string $token): bool
    {
        return $this->current() !== $token;
    }

    /**
     * Whether the tokens are none or more than the limit.
     *
     * @param  array<array-key, mixed>  $tokens
     * @return bool
     *
     * @phpstan-assert-if-false !=array{} $tokens
     */
    private function isEmptyOrOverLimit(array $tokens): bool
    {
        return $tokens === [] || count($tokens) > self::TOKEN_LIMIT;
    }
}
