<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;

/**
 * Finds a fixed value a method can choose, such as a label or a case: a text that is not empty, an enum case or class
 * constant, or the translation of a written key. Numbers, yes or no, null and anything worked out are no such value.
 */
final class FixedValueReader
{
    /**
     * The functions that look a text up by its key.
     */
    private const array TRANSLATORS = [
        '__',
        'trans',
    ];

    /**
     * Whether the value is one fixed choice.
     */
    public static function isFixed(Expr $value): bool
    {
        return match (true) {
            $value instanceof String_ => $value->value !== '',
            $value instanceof ClassConstFetch => self::isCaseOrConstant($value),
            $value instanceof FuncCall => self::isTranslation($value),
            default => false,
        };
    }

    /**
     * Whether the fetch names a case or a constant, not the class itself.
     */
    private static function isCaseOrConstant(ClassConstFetch $fetch): bool
    {
        return $fetch->name instanceof Identifier && strtolower($fetch->name->toString()) !== 'class';
    }

    /**
     * Whether the call translates a key written in the code.
     */
    private static function isTranslation(FuncCall $call): bool
    {
        $isTranslator = $call->name instanceof Name && in_array($call->name->getLast(), self::TRANSLATORS, true);
        $key = $call->getRawArgs()[0] ?? null;

        return $isTranslator && $key instanceof Arg && $key->value instanceof String_;
    }
}
