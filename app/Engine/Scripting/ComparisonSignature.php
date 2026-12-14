<?php

declare(strict_types=1);

namespace App\Engine\Scripting;

use App\Engine\Scripting\Enums\ScriptType;

/**
 * The types a comparison takes on its left and on its right; an empty list takes every type.
 */
final readonly class ComparisonSignature
{
    /**
     * @param  list<ScriptType>  $left
     * @param  list<ScriptType>  $right
     */
    private function __construct(public array $left, public array $right) {}

    /**
     * Any value on both sides.
     */
    public static function ofAny(): self
    {
        return new self([], []);
    }

    /**
     * A text on both sides.
     */
    public static function ofTexts(): self
    {
        return new self([ScriptType::Text], [ScriptType::Text]);
    }

    /**
     * A number on both sides.
     */
    public static function ofNumbers(): self
    {
        return new self([ScriptType::Number], [ScriptType::Number]);
    }

    /**
     * Any value on the left, and a list of values on the right.
     */
    public static function ofValueAndList(): self
    {
        return new self([], [ScriptType::List]);
    }

    /**
     * A text or a list on the left, and any value on the right.
     */
    public static function ofTextOrListAndValue(): self
    {
        return new self([ScriptType::Text, ScriptType::List], []);
    }

    /**
     * Whether a value of the type may stand on the left.
     */
    public function takesLeft(ScriptType $type): bool
    {
        return self::takes($this->left, $type);
    }

    /**
     * Whether a value of the type may stand on the right.
     */
    public function takesRight(ScriptType $type): bool
    {
        return self::takes($this->right, $type);
    }

    /**
     * Whether the types take the type.
     *
     * @param  list<ScriptType>  $types
     * @param  ScriptType  $type
     * @return bool
     */
    private static function takes(array $types, ScriptType $type): bool
    {
        return $types === [] || in_array($type, $types, true);
    }
}
