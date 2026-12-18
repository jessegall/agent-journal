<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Bridges;

use Override;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Spatie's laravel-data: from() on one of the project's value classes gives an object of that class.
 */
final readonly class DataTypeBridge implements TypeBridge
{
    /**
     * The bases of the project's value classes, whose from() the data library declares outside the tree.
     */
    public const array VALUE_BASES = [
        'App\\Engine\\Data\\JournalData',
        'App\\Engine\\Data\\JournalDto',
        'App\\Engine\\Data\\JournalResource',
    ];

    /**
     * The maker the data library gives every value class.
     */
    public const string VALUE_METHOD = 'from';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function typeOf(Expr $value, TypeFamilyIndex $types): string|null
    {
        $isValueMethod = $value instanceof StaticCall && $value->name instanceof Identifier && $value->name->toString() === self::VALUE_METHOD;
        $className = $isValueMethod && $value->class instanceof Name && ! $value->class->isSpecialClassName() ? CodebaseTree::resolvedNameOf($value->class) : null;

        if ($className !== null && self::isValueClass($className, $types)) {
            return $className;
        }

        return null;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function elementTypeOf(Expr $value, TypeFamilyIndex $types): string|null
    {
        return null;
    }

    /**
     * Whether the class is one of the project's value classes.
     */
    public static function isValueClass(string $className, TypeFamilyIndex $types): bool
    {
        return array_any(self::VALUE_BASES, $types->isBelow($className, ?));
    }
}
