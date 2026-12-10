<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Types;

use App\Deprecated\Models\Support\RelatedResource;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use Spatie\TypeScriptTransformer\PhpNodes\PhpPropertyNode;
use Spatie\TypeScriptTransformer\References\ClassStringReference;
use Spatie\TypeScriptTransformer\Transformers\ClassPropertyProcessors\ClassPropertyProcessor;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptGeneric;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptProperty;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptReference;

/**
 * Writes a resource's single relation, RelatedResource<X>, as an optional field of the related resource X: it is sent
 * only when the model loaded the relation.
 *
 * @deprecated
 */
final class RelatedResourceTypeProcessor implements ClassPropertyProcessor
{
    public function execute(
        PhpPropertyNode $phpPropertyNode,
        TypeNode|null $annotation,
        TypeScriptProperty $property,
    ): TypeScriptProperty {
        $type = $property->type;
        $isRelatedResource = $type instanceof TypeScriptGeneric && self::namesRelatedResource($type);

        if (! $isRelatedResource) {
            return $property;
        }

        $property->type = $type->genericTypes[0];
        $property->isOptional = true;

        return $property;
    }

    private static function namesRelatedResource(TypeScriptGeneric $type): bool
    {
        $reference = $type->type;

        return $reference instanceof TypeScriptReference
            && $reference->reference instanceof ClassStringReference
            && $reference->reference->classString === RelatedResource::class;
    }
}
