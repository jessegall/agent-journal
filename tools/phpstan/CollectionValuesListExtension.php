<?php

declare(strict_types=1);

namespace Tools\PHPStan;

use Illuminate\Support\Collection;
use Override;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\Accessory\AccessoryArrayListType;
use PHPStan\Type\ArrayType;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\IntegerType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/**
 * Gives ->values()->all() on a collection its list type, which Laravel's doc comments cannot say.
 */
final class CollectionValuesListExtension implements DynamicMethodReturnTypeExtension
{
    /**
     * The collection class whose all() this extension types.
     *
     * @return class-string
     */
    #[Override]
    public function getClass(): string
    {
        return Collection::class;
    }

    /**
     * Whether the method is all().
     *
     * @param  MethodReflection  $methodReflection
     * @return bool
     */
    #[Override]
    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getName() === 'all';
    }

    /**
     * A list of the collection's values when all() is called right after values(); otherwise the declared type.
     *
     * @param  MethodReflection  $methodReflection
     * @param  MethodCall  $methodCall
     * @param  Scope  $scope
     * @return Type|null
     */
    #[Override]
    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $values = $methodCall->var;

        $isAfterValues = $values instanceof MethodCall
            && $values->name instanceof Identifier
            && $values->name->name === 'values';

        if (! $isAfterValues) {
            return null;
        }

        $valueType = $scope->getType($values)->getTemplateType(Collection::class, 'TValue');
        $arrayType = new ArrayType(new IntegerType(), $valueType);

        return TypeCombinator::intersect($arrayType, new AccessoryArrayListType());
    }
}
