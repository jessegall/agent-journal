<?php

declare(strict_types=1);

namespace App\Support\Types;

use Inertia\LiveProp;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use Spatie\TypeScriptTransformer\PhpNodes\PhpPropertyNode;
use Spatie\TypeScriptTransformer\References\ClassStringReference;
use Spatie\TypeScriptTransformer\Transformers\ClassPropertyProcessors\ClassPropertyProcessor;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptNode;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptProperty;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptReference;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptUnion;

/**
 * Leaves LiveProp out of a page property's type: a live prop is sent with every page, so its type is its value alone
 * and stays required.
 */
final class LiveValueTypeProcessor implements ClassPropertyProcessor
{
    public function execute(
        PhpPropertyNode $phpPropertyNode,
        TypeNode|null $annotation,
        TypeScriptProperty $property,
    ): TypeScriptProperty {
        if (! $property->type instanceof TypeScriptUnion) {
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
        if (count($types) === 1) {
            return $types[0];
        }

        return new TypeScriptUnion($types);
    }

    private static function isValueType(TypeScriptNode $type): bool
    {
        if (! $type instanceof TypeScriptReference || ! $type->reference instanceof ClassStringReference) {
            return true;
        }

        return $type->reference->classString !== LiveProp::class;
    }
}
