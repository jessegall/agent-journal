<?php

declare(strict_types=1);

namespace App\Support\Types;

use Inertia\AlwaysProp;
use Inertia\LiveProp;
use Inertia\MergeProp;
use Inertia\OnceProp;
use Inertia\ScrollProp;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\PhpNodes\PhpPropertyNode;
use Spatie\TypeScriptTransformer\References\ClassStringReference;
use Spatie\TypeScriptTransformer\Transformers\ClassPropertyProcessors\ClassPropertyProcessor;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptGeneric;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptNode;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptProperty;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptReference;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptUnion;

/**
 * Leaves out of a page property's type the prop types a full visit always sends, so the property's type is its value
 * alone and stays required; a prop that may be missing (optional or deferred) is left to be marked optional.
 */
final class SentValueTypeProcessor implements ClassPropertyProcessor
{
    /**
     * The prop types whose value every full visit sends, however lazily it is worked out.
     */
    public const array SENT_TYPES = [
        ClosureLazy::class,
        LiveProp::class,
        AlwaysProp::class,
        OnceProp::class,
        MergeProp::class,
        ScrollProp::class,
    ];

    public function execute(
        PhpPropertyNode $phpPropertyNode,
        TypeNode|null $annotation,
        TypeScriptProperty $property,
    ): TypeScriptProperty {
        if (! $this->isUnionProperty($property)) {
            return $property;
        }

        $valueTypes = array_filter($property->type->types, self::isValueType(...));
        $types = array_values($valueTypes);
        $property->type = self::typeOf($types);

        return $property;
    }

    /**
     * @param  list<TypeScriptNode>  $types
     */
    private static function typeOf(array $types): TypeScriptNode
    {
        if (self::namesSingleType($types)) {
            return $types[0];
        }

        return new TypeScriptUnion($types);
    }

    private static function isValueType(TypeScriptNode $type): bool
    {
        // A generic prop type, such as a scroll prop of its page, is judged by the type it is generic over.
        if (self::isTypeScriptGeneric($type)) {
            return self::isValueType($type->type);
        }

        $reference = self::classReference($type);

        if ($reference === null) {
            return true;
        }

        return ! in_array($reference->classString, self::SENT_TYPES, true);
    }

    /** @phpstan-assert-if-true TypeScriptGeneric $type */
    private static function isTypeScriptGeneric(
        TypeScriptNode $type,
    ): bool {
        return $type instanceof TypeScriptGeneric;
    }

    /** @param  array<array-key, mixed>  $types */
    private static function namesSingleType(array $types): bool
    {
        return count($types) === 1;
    }

    /** @phpstan-assert-if-true TypeScriptUnion $property->type */
    private function isUnionProperty(TypeScriptProperty $property): bool
    {
        return $property->type instanceof TypeScriptUnion;
    }

    private static function classReference(TypeScriptNode $type): ClassStringReference|null
    {
        if (self::isClassStringReference($type)) {
            return $type->reference;
        }

        return null;
    }

    /** @phpstan-assert-if-true =\Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptReference $type */
    private static function isClassStringReference(
        \Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptNode $type,
    ): bool
    {
        return $type instanceof TypeScriptReference && $type->reference instanceof ClassStringReference;
    }
}
