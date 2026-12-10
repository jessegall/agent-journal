<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use Domain\Scripts\Enums\ComparisonOperator;
use Spatie\LaravelData\Data;

/**
 * @deprecated
 */
final class ScriptComparison extends Data
{
    public function __construct(
        public readonly ComparisonOperator $operator,
        public readonly bool|int|float|string|null $literal = null,
    ) {}

    public function label(): string
    {
        $flags = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION;
        $literal = json_encode($this->literal, $flags);

        return "{$this->operator->value} {$literal}";
    }

    public function matches(mixed $value): bool
    {
        $bothNumbers = self::isNumber($value) && self::isNumber($this->literal);
        $equal = $bothNumbers ? $value == $this->literal : $value === $this->literal;

        return $equal === ($this->operator === ComparisonOperator::Equal);
    }

    private static function isNumber(mixed $value): bool
    {
        return is_int($value) || is_float($value);
    }
}
