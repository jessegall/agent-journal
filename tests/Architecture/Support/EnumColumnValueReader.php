<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeFinder;
use Tools\Refactoring\PHP\Support\CodebaseTree;

/**
 * Reads the values a model gives its columns cast to a class, in its $attributes and in its assignments, where the
 * value is the stored value of a case (Enum::Case->value) or a literal.
 */
final class EnumColumnValueReader
{
    /**
     * Each value given as a stored value or a literal to a column cast to a class, with the column and the class.
     *
     * @param  Class_  $class
     * @return list<array{Expr, string, string}>
     */
    public static function storedValuesOf(Class_ $class): array
    {
        $casts = self::castsOf($class);
        $found = [];

        foreach (self::givenValuesOf($class) as [$column, $value]) {
            $cast = $casts[$column] ?? null;

            if ($cast !== null && self::isStoredValue($value)) {
                $found[] = [
                    $value,
                    $column,
                    $cast,
                ];
            }
        }

        return $found;
    }

    /**
     * The case a stored value names: the Enum::Case of Enum::Case->value, or none for a literal.
     */
    public static function caseOf(Expr $value): ClassConstFetch|null
    {
        if ($value instanceof PropertyFetch && $value->var instanceof ClassConstFetch) {
            return $value->var;
        }

        return null;
    }

    /**
     * Each column and the value the class gives it: the entries of $attributes and every assignment to a column.
     *
     * @param  Class_  $class
     * @return list<array{string, Expr}>
     */
    private static function givenValuesOf(Class_ $class): array
    {
        $given = [];

        foreach ($class->getProperties() as $property) {
            $default = $property->props[0]->default ?? null;

            if ($property->props[0]->name->toString() === 'attributes' && $default instanceof Array_) {
                foreach ($default->items as $item) {
                    if ($item->key instanceof String_) {
                        $given[] = [
                            $item->key->value,
                            $item->value,
                        ];
                    }
                }
            }
        }

        foreach (new NodeFinder()->findInstanceOf($class->getMethods(), Assign::class) as $assign) {
            $column = $assign->var instanceof PropertyFetch && $assign->var->name instanceof Identifier
                ? $assign->var->name->toString()
                : null;

            if ($column !== null) {
                $given[] = [
                    $column,
                    $assign->expr,
                ];
            }
        }

        return $given;
    }

    /**
     * Whether the value is the stored value of a case or a text or number literal.
     */
    private static function isStoredValue(Expr $value): bool
    {
        $isCaseValue = self::caseOf($value) !== null && $value instanceof PropertyFetch
            && $value->name instanceof Identifier && $value->name->toString() === 'value';

        return $isCaseValue || $value instanceof String_ || $value instanceof Int_;
    }

    /**
     * The class each column is cast to, by the column, as casts() returns them; a cast with arguments is left out.
     *
     * @param  Class_  $class
     * @return array<string, string>
     */
    private static function castsOf(Class_ $class): array
    {
        $casts = [];
        $returns = new NodeFinder()->findInstanceOf($class->getMethod('casts')->stmts ?? [], Return_::class);

        foreach ($returns as $return) {
            foreach ($return->expr instanceof Array_ ? $return->expr->items : [] as $item) {
                $cast = $item->value;

                $isClass = $cast instanceof ClassConstFetch && $cast->class instanceof Name
                    && $cast->name instanceof Identifier && $cast->name->toString() === 'class';

                if ($item->key instanceof String_ && $isClass) {
                    $casts[$item->key->value] = CodebaseTree::resolvedNameOf($cast->class);
                }
            }
        }

        return $casts;
    }
}
