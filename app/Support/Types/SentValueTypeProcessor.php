<?php

declare(strict_types=1);

namespace App\Support\Types;

use App\Http\Pages\Props\DeepMergeValue;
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
        DeepMergeValue::class,
        ScrollProp::class,
    ];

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
        // A generic prop type, such as a scroll prop of its page, is judged by the type it is generic over.
        if ($type instanceof TypeScriptGeneric) {
            return self::isValueType($type->type);
        }

        if (! $type instanceof TypeScriptReference || ! $type->reference instanceof ClassStringReference) {
            return true;
        }

        return ! in_array($type->reference->classString, self::SENT_TYPES, true);
    }
}
