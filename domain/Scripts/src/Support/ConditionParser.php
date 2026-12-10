<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use App\Deprecated\Shell\Attributes\DecodesAnyJson;
use ArrayIterator;
use Domain\Scripts\Data\BooleanOperand;
use Domain\Scripts\Data\LogicalOperand;
use Domain\Scripts\Data\ScriptCondition;
use Domain\Scripts\Dtos\ScriptLine;
use Domain\Scripts\Enums\ComparisonOperator;
use Domain\Scripts\Enums\DiagnosticCode;
use Domain\Scripts\Enums\LogicOperator;
use Domain\Scripts\Exceptions\ScriptSyntaxError;

/**
 * @deprecated
 */
final class ConditionParser
{
    private const int TOKEN_LIMIT = 128;

    private const string TOKEN = <<<'REGEX'
        ~"(?:[^"\\]|\\.)*"|==|!=|[()]|[^\s()!="]+|[^\s]~u
        REGEX;

    private const string LITERAL = <<<'REGEX'
        ~^(?:"(?:[^"\\]|\\.)*"|true|false|null|-?(?:0|[1-9]\d*)(?:\.\d+)?(?:[eE][+-]?\d+)?)$~D
        REGEX;

    /**
     * @param  ArrayIterator<int, string>  $tokens
     */
    private function __construct(private readonly ScriptLine $line, private readonly ArrayIterator $tokens) {}

    public static function parse(ScriptLine $line): ScriptCondition
    {
        $count = preg_match_all(self::TOKEN, $line->operand, $pieces);

        if (self::hasInvalidTokenCount($count)) {
            throw self::invalid($line);
        }

        $parser = new self($line, new ArrayIterator($pieces[0]));
        $condition = $parser->either();

        if ($parser->current() !== null) {
            throw self::invalid($line);
        }

        return $condition;
    }

    private function either(): ScriptCondition
    {
        $terms = [$this->both()];

        while ($this->consume(LogicOperator::Or->value)) {
            $terms[] = $this->both();
        }

        if ($this->hasSingleTerm($terms)) {
            return $terms[0];
        }

        return LogicalOperand::from(['operator' => LogicOperator::Or, 'terms' => $terms]);
    }

    private function both(): ScriptCondition
    {
        $terms = [$this->term()];

        while ($this->consume(LogicOperator::And->value)) {
            $terms[] = $this->term();
        }

        if ($this->hasSingleTerm($terms)) {
            return $terms[0];
        }

        return LogicalOperand::from(['operator' => LogicOperator::And, 'terms' => $terms]);
    }

    private function term(): ScriptCondition
    {
        if ($this->consume(LogicOperator::Not->value)) {
            return LogicalOperand::from(['operator' => LogicOperator::Not, 'terms' => [$this->term()]]);
        }

        if ($this->consume('(')) {
            $condition = $this->either();

            if (! $this->consume(')')) {
                throw self::invalid($this->line);
            }

            return $condition;
        }

        return $this->field();
    }

    private function field(): BooleanOperand
    {
        $field = $this->current();
        $path = '/^([A-Za-z][A-Za-z0-9_]*)\.([A-Za-z_]\w*(?:\.[A-Za-z_]\w*)*)$/D';

        $hasFieldPath = $field !== null && preg_match($path, $field, $pieces) === 1;

        if (! $hasFieldPath) {
            throw self::invalid($this->line);
        }

        $this->tokens->next();
        $object = strtolower($pieces[1]);

        $operand = [
            'object' => $object,
            'member' => $pieces[2],
            'isNegated' => false,
        ];

        $operator = $this->comparisonOperator();

        if ($operator !== null) {
            $this->tokens->next();

            $operand['comparison'] = [
                'operator' => $operator,
                'literal' => $this->literal(),
            ];
        }

        return BooleanOperand::from($operand);
    }

    /**
     * The comparison the next symbol starts, or none when the operand stands alone.
     */
    private function comparisonOperator(): ComparisonOperator|null
    {
        $symbol = $this->current();

        if ($symbol === null) {
            return null;
        }

        return ComparisonOperator::tryFrom($symbol);
    }

    #[DecodesAnyJson]
    private function literal(): bool|int|float|string|null
    {
        $token = $this->current();

        if ($this->hasInvalidLiteral($token)) {
            throw self::invalid($this->line);
        }

        $value = json_decode($token, flags: JSON_THROW_ON_ERROR);

        if ($this->hasNonFiniteNumber($value)) {
            throw self::invalid($this->line);
        }

        $this->tokens->next();

        return $value;
    }

    private function consume(string $token): bool
    {
        if ($this->expectsDifferentToken($token)) {
            return false;
        }

        $this->tokens->next();

        return true;
    }

    private function current(): string|null
    {
        if (! $this->tokens->valid()) {
            return null;
        }

        return $this->tokens->current();
    }

    private static function invalid(ScriptLine $line): ScriptSyntaxError
    {
        return ScriptSyntaxError::at(DiagnosticCode::InvalidForm, $line->operandSource, 'Invalid condition.');
    }

    /** @param  array<array-key, mixed>  $terms */
    private function hasSingleTerm(array $terms): bool
    {
        return count($terms) === 1;
    }

    /** @phpstan-assert-if-false !=false $count */
    private static function hasInvalidTokenCount(int|false $count): bool
    {
        return $count === false || $count === 0 || $count > self::TOKEN_LIMIT;
    }

    /** @phpstan-assert-if-false !=null $token */
    private function hasInvalidLiteral(string|null $token = null): bool
    {
        return $token === null || preg_match(self::LITERAL, $token) !== 1 || ! json_validate($token);
    }

    /** @phpstan-assert-if-true =float $value */
    private function hasNonFiniteNumber(mixed $value): bool
    {
        return is_float($value) && ! is_finite($value);
    }

    private function expectsDifferentToken(string $token): bool
    {
        return $this->current() !== $token;
    }
}
