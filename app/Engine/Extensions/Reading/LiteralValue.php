<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Reading;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;

/**
 * Reads the value an expression is written as: a text, a number, yes or no, a class name, or a list of these.
 */
final class LiteralValue
{
    /**
     * The value; none for an expression that is worked out while it runs.
     *
     * @param  Expr  $expression
     * @return Option<mixed>
     */
    public static function of(Expr $expression): Option
    {
        return match (true) {
            $expression instanceof String_, $expression instanceof Int_ => new Some($expression->value),
            $expression instanceof Expr\ClassConstFetch => self::classNameOf($expression),
            $expression instanceof Expr\ConstFetch => self::constantOf($expression),
            $expression instanceof Expr\BinaryOp\Concat => self::joinedOf($expression),
            $expression instanceof Expr\Array_ => self::listOf($expression),
            default => new None(),
        };
    }

    /**
     * @param  Expr\ClassConstFetch  $fetch
     * @return Option<mixed>
     */
    private static function classNameOf(Expr\ClassConstFetch $fetch): Option
    {
        $isClassName = $fetch->class instanceof Name && $fetch->name instanceof Identifier
            && $fetch->name->toLowerString() === 'class';

        if (! $isClassName) {
            return new None();
        }

        return new Some($fetch->class->toString());
    }

    /**
     * @param  Expr\ConstFetch  $fetch
     * @return Option<mixed>
     */
    private static function constantOf(Expr\ConstFetch $fetch): Option
    {
        return match ($fetch->name->toLowerString()) {
            'true' => new Some(true),
            'false' => new Some(false),
            default => new None(),
        };
    }

    /**
     * @param  Expr\BinaryOp\Concat  $concat
     * @return Option<mixed>
     */
    private static function joinedOf(Expr\BinaryOp\Concat $concat): Option
    {
        foreach (self::of($concat->left) as $left) {
            foreach (self::of($concat->right) as $right) {
                return new Some($left.$right);
            }
        }

        return new None();
    }

    /**
     * @param  Expr\Array_  $array
     * @return Option<mixed>
     */
    private static function listOf(Expr\Array_ $array): Option
    {
        $values = [];

        foreach ($array->items as $item) {
            $value = self::of($item->value);

            if ($value->isEmpty() || $item->unpack) {
                return new None();
            }

            if ($item->key === null) {
                $values[] = $value->get();

                continue;
            }

            $key = self::of($item->key);

            if ($key->isEmpty()) {
                return new None();
            }

            $values[$key->get()] = $value->get();
        }

        return new Some($values);
    }
}
