<?php

declare(strict_types=1);

namespace App\Http\Types;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Live\LateOptionalValue;
use Inertia\AlwaysProp;
use Inertia\DeferProp;
use Inertia\LiveProp;
use Inertia\OnceProp;
use Inertia\OptionalProp;
use Inertia\ScrollProp;
use Override;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use ReflectionProperty;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Optional;
use Spatie\LaravelTypeScriptTransformer\LaravelData\Transformers\DataClassTransformer;
use Spatie\TypeScriptTransformer\Data\TransformationContext;
use Spatie\TypeScriptTransformer\PhpNodes\PhpClassNode;
use Spatie\TypeScriptTransformer\PhpNodes\PhpNamedTypeNode;
use Spatie\TypeScriptTransformer\PhpNodes\PhpPropertyNode;
use Spatie\TypeScriptTransformer\PhpNodes\PhpTypeNode;
use Spatie\TypeScriptTransformer\PhpNodes\PhpUnionTypeNode;
use Spatie\TypeScriptTransformer\TypeResolvers\Data\ParsedClass;
use Spatie\TypeScriptTransformer\TypeResolvers\Data\ParsedNameAndType;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptNode;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptProperty;

/**
 * Transforms a Data class to its TypeScript type, leaving out properties marked #[Hidden], such as an injected request
 * or store. An optional property can be absent on the first page load.
 */
final class HiddenAwareDataTransformer extends DataClassTransformer
{
    /**
     * The Inertia prop types a page property may be declared with; the type of its value stands beside them.
     */
    private const array INERTIA_PROPERTY_TYPES = [
        OptionalProp::class,
        LateOptionalValue::class,
        DeferProp::class,
        OnceProp::class,
        AlwaysProp::class,
        LiveProp::class,
        ScrollProp::class,
    ];

    /**
     * The prop types that omit the initial value, even in a union with other types.
     */
    private const array MISSING_TYPES = [
        OptionalProp::class,
        LateOptionalValue::class,
        DeferProp::class,
        Optional::class,
    ];

    public function __construct()
    {
        parent::__construct(self::INERTIA_PROPERTY_TYPES);
    }

    /**
     * The annotation of the property with the class or trait whose imports its names are read by: a property of a trait
     * names what the trait imports.
     *
     * @param  PhpPropertyNode  $phpPropertyNode
     * @param  PhpClassNode  $phpClassNode
     * @param  ParsedClass|null  $parsedClass
     * @return array{0: ParsedNameAndType|null, 1: PhpClassNode}
     */
    #[Override]
    protected function resolvePropertyAnnotation(
        PhpPropertyNode $phpPropertyNode,
        PhpClassNode $phpClassNode,
        ParsedClass|null $parsedClass,
    ): array {
        [$annotation, $annotationClass] = parent::resolvePropertyAnnotation(
            $phpPropertyNode,
            $phpClassNode,
            $parsedClass,
        );

        return [$annotation, self::traitDeclaring($phpPropertyNode)->getOrElse($annotationClass)];
    }

    /**
     * Whether the property stays out of the type: hidden by the transformer's own attribute or by Spatie's.
     */
    #[Override]
    protected function isPropertyHidden(
        PhpPropertyNode $phpPropertyNode,
        PhpClassNode $phpClassNode,
        TypeScriptProperty $property,
    ): bool {
        $isHiddenFromData = $phpPropertyNode->getAttributes(Hidden::class) !== [];

        return $isHiddenFromData || parent::isPropertyHidden($phpPropertyNode, $phpClassNode, $property);
    }

    /**
     * Whether the declaration or a transformer attribute makes the initial value optional.
     */
    #[Override]
    protected function isPropertyOptional(
        PhpPropertyNode $phpPropertyNode,
        PhpClassNode $phpClassNode,
        TypeScriptNode $type,
        TransformationContext $context,
    ): bool {
        $isMarkedOptional = parent::isPropertyOptional($phpPropertyNode, $phpClassNode, $type, $context);

        return $isMarkedOptional || self::isInitiallyOptional($phpPropertyNode);
    }

    /**
     * Keeps the property's original optional flag when Spatie unwraps an Inertia prop.
     */
    #[Override]
    protected function runClassPropertyProcessors(
        PhpPropertyNode $phpPropertyNode,
        TypeNode|null $annotation,
        TypeScriptProperty $property,
    ): TypeScriptProperty|null {
        $isOptional = $property->isOptional;
        $result = parent::runClassPropertyProcessors($phpPropertyNode, $annotation, $property);

        if ($result !== null) {
            $result->isOptional = $isOptional;
        }

        return $result;
    }

    /**
     * The trait whose doc comment the property carries; none for a property a class declares itself.
     *
     * @param  PhpPropertyNode  $property
     * @return Option<PhpClassNode>
     */
    private static function traitDeclaring(PhpPropertyNode $property): Option
    {
        $name = $property->getName();
        $comment = $property->getDocComment();

        if ($comment === null) {
            return new None();
        }

        foreach (class_uses_recursive($property->getDeclaringClass()->reflection->getName()) as $trait) {
            if (! trait_exists($trait) || ! property_exists($trait, $name)) {
                continue;
            }

            if (new ReflectionProperty($trait, $name)->getDocComment() === $comment) {
                return new Some(PhpClassNode::fromClassString($trait));
            }
        }

        return new None();
    }

    /**
     * Whether the declared type of the property names a type whose value is not sent on the first load.
     */
    private static function isInitiallyOptional(PhpPropertyNode $property): bool
    {
        $type = $property->getType();

        if ($type === null) {
            return false;
        }

        $members = $type instanceof PhpUnionTypeNode ? $type->getTypes() : [$type];

        return array_any($members, self::isMissingType(...));
    }

    /**
     * Whether the type is one whose value is not sent on the first load.
     */
    private static function isMissingType(PhpTypeNode $type): bool
    {
        return $type instanceof PhpNamedTypeNode && in_array($type->getName(), self::MISSING_TYPES, true);
    }
}
