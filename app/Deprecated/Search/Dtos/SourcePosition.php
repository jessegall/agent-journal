<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Dtos;

use App\Deprecated\Search\Exceptions\SearchValueInvalid;
use Spatie\LaravelData\Dto;

/**
 * Where a source stopped: the fields its own provider chose, such as a tier, the last examined id and a high
 * water. Only the owning provider reads them; the search keeps them and compares two for equality.
 *
 * @deprecated
 */
final class SourcePosition extends Dto
{
    public const int FIELD_LIMIT = 16;

    public const int TEXT_BYTE_LIMIT = 64;

    /**
     * @param  array<string, int|string>  $fields
     */
    private function __construct(public readonly array $fields) {}

    /**
     * @param  array<string, int|string>  $fields
     *
     * @throws SearchValueInvalid
     */
    public static function of(array $fields): self
    {
        if (self::exceedsFieldLimit($fields)) {
            throw SearchValueInvalid::outOfRange('position field count', self::FIELD_LIMIT);
        }

        foreach ($fields as $name => $value) {
            if (self::hasInvalidField($name, $value)) {
                throw SearchValueInvalid::forPositionField($name);
            }
        }

        ksort($fields, SORT_STRING);

        return new self($fields);
    }

    public function integer(string $name): int
    {
        $value = $this->fields[$name] ?? throw SearchValueInvalid::forPositionField($name);

        if (! $this->isValueInteger($value)) {
            throw SearchValueInvalid::forPositionField($name);
        }

        return $value;
    }

    public function text(string $name): string
    {
        $value = $this->fields[$name] ?? throw SearchValueInvalid::forPositionField($name);

        if (! $this->isValueText($value)) {
            throw SearchValueInvalid::forPositionField($name);
        }

        return $value;
    }

    public function equals(self $other): bool
    {
        return $this->fields === $other->fields;
    }

    /** @phpstan-assert-if-true int $value */
    private function isValueInteger(mixed $value): bool
    {
        return is_int($value);
    }

    /** @phpstan-assert-if-true string $value */
    private function isValueText(mixed $value): bool
    {
        return is_string($value);
    }

    /** @param  array<array-key, mixed>  $fields */
    private static function exceedsFieldLimit(array $fields): bool
    {
        return count($fields) > self::FIELD_LIMIT;
    }

    private static function hasInvalidField(string $name, int|string $value): bool
    {
        return preg_match('/^[a-z][a-z_]*$/', $name) !== 1
            || (is_string($value) && strlen($value) > self::TEXT_BYTE_LIMIT);
    }
}
