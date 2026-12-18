<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Bridges;

use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Laravel's container: make(X::class) on the application or the container, and app(X::class) or resolve(X::class),
 * give an object of X.
 */
final readonly class ContainerTypeBridge implements TypeBridge
{
    /**
     * The container's methods that give the object of the class they are named.
     */
    private const array MAKE_METHODS = [
        'make',
        'makeWith',
    ];

    /**
     * The functions that give the object of the class they are named.
     */
    private const array MAKE_FUNCTIONS = [
        'app',
        'resolve',
    ];

    /**
     * The constant that names a class.
     */
    private const string CLASS_CONSTANT = 'class';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function elementTypeOf(Expr $value, TypeFamilyIndex $types): string|null
    {
        return null;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function typeOf(Expr $value, TypeFamilyIndex $types): string|null
    {
        $isMake = match (true) {
            $value instanceof MethodCall => $value->name instanceof Identifier && in_array($value->name->toString(), self::MAKE_METHODS, true),
            $value instanceof FuncCall => $value->name instanceof Name && in_array($value->name->toLowerString(), self::MAKE_FUNCTIONS, true),
            default => false,
        };

        $first = $isMake && ! $value->isPartialFunctionApplication() ? $value->args[0] ?? null : null;

        if ($first instanceof Arg) {
            return self::namedClassOf($first->value);
        }

        return null;
    }

    /**
     * The class an X::class constant names, none for any other value.
     */
    private static function namedClassOf(Expr $value): string|null
    {
        $isClassName = $value instanceof ClassConstFetch && $value->class instanceof Name && $value->name instanceof Identifier
            && $value->name->toLowerString() === self::CLASS_CONSTANT && ! $value->class->isSpecialClassName();

        if ($isClassName) {
            return CodebaseTree::resolvedNameOf($value->class);
        }

        return null;
    }
}
