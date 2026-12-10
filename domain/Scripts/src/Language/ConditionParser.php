<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use Domain\Scripts\Language\Nodes\AllOf;
use Domain\Scripts\Language\Nodes\AnyOf;
use Domain\Scripts\Language\Nodes\Comparison;
use Domain\Scripts\Language\Nodes\Condition;
use Domain\Scripts\Language\Nodes\Not;
use Domain\Scripts\Language\Nodes\Operand;
use Domain\Scripts\Language\Nodes\Truthy;

/**
 * Reads a condition: comparisons with == and !=, an operand alone, joined with AND and OR, turned with NOT, grouped
 * with parentheses. AND binds before OR, and NOT before both.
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

    private function anyOf(): Condition
    {
        $conditions = [$this->allOf()];

        while ($this->current() === 'OR') {
            $this->position++;
            $conditions[] = $this->allOf();
        }

        if (count($conditions) === 1) {
            return $conditions[0];
        }

        return new AnyOf($conditions);
    }

    private function allOf(): Condition
    {
        $conditions = [$this->unary()];

        while ($this->current() === 'AND') {
            $this->position++;
            $conditions[] = $this->unary();
        }

        if (count($conditions) === 1) {
            return $conditions[0];
        }

        return new AllOf($conditions);
    }

    private function unary(): Condition
    {
        if ($this->current() === 'NOT') {
            $this->position++;

            return new Not($this->unary());
        }

        if ($this->current() === '(') {
            $this->position++;
            $condition = $this->anyOf();
            $this->expect(')');

            return $condition;
        }

        return $this->comparison();
    }

    private function comparison(): Condition
    {
        $left = $this->nextOperand();
        $operator = $this->current();

        if ($operator !== '==' && $operator !== '!=') {
            return new Truthy($left);
        }

        $this->position++;

        return new Comparison($left, $operator === '==', $this->nextOperand());
    }

    private function nextOperand(): Operand
    {
        $token = $this->current();

        if ($token === '' || in_array($token, ['(', ')', '==', '!=', 'AND', 'OR', 'NOT'], true)) {
            throw ScriptSyntaxError::at($this->line, 'Expected a value or a field.');
        }

        $this->position++;

        return $this->operandOf($token);
    }

    private function operandOf(string $token): Operand
    {
        if (preg_match('~^[A-Za-z_]\w*(\.\w+)*$~D', $token) === 1 && ! in_array($token, [
            'true',
            'false',
            'null',
        ], true)) {
            return Operand::field(explode('.', $token));
        }

        if (! json_validate($token)) {
            throw ScriptSyntaxError::at($this->line, "{$token} is not a value or a field.");
        }

        return Operand::literal(json_decode($token, true));
    }

    private function expect(string $token): void
    {
        if ($this->current() !== $token) {
            throw ScriptSyntaxError::at($this->line, "Expected {$token}.");
        }

        $this->position++;
    }

    private function current(): string
    {
        return $this->tokens[$this->position] ?? '';
    }

    /**
     * @return list<string>
     */
    private function tokensOf(string $text): array
    {
        $tokens = [];
        $offset = 0;
        $length = strlen($text);

        while ($offset < $length && trim(substr($text, $offset)) !== '') {
            if (preg_match(self::TOKENS, $text, $match, 0, $offset) !== 1) {
                throw ScriptSyntaxError::at($this->line, 'The condition cannot be read.');
            }

            $tokens[] = $match[1];
            $offset += strlen($match[0]);
        }

        if ($tokens === [] || count($tokens) > self::TOKEN_LIMIT) {
            throw ScriptSyntaxError::at($this->line, 'A condition holds one to 200 parts.');
        }

        return $tokens;
    }
}
