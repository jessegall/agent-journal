<?php

declare(strict_types=1);

namespace App\Support\Types;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\ComponentRenderers;
use App\Reflection\SourceNodeAttributes;
use App\Support\Reflector;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden as DataHidden;
use Spatie\LaravelTypeScriptTransformer\LaravelData\Transformers\DataClassTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Spatie\TypeScriptTransformer\Data\TransformationContext;
use Spatie\TypeScriptTransformer\PhpNodes\PhpClassNode;
use Spatie\TypeScriptTransformer\PhpNodes\PhpPropertyNode;
use Spatie\TypeScriptTransformer\Transformed\Transformed;
use Spatie\TypeScriptTransformer\Transformed\Untransformable;
use Spatie\TypeScriptTransformer\TypeResolvers\Data\ParsedClass;
use Spatie\TypeScriptTransformer\TypeResolvers\Data\ParsedNameAndType;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptIdentifier;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptLiteral;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptNode;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptObject;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptProperty;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptRaw;

/**
 * Turns the Data classes marked #[TypeScript] into TypeScript types, and keeps a property marked with Laravel Data's
 * #[Hidden] out of the type as well as off the wire, so an injected service never reaches the browser's types.
 */
final class HiddenAwareDataTransformer extends DataClassTransformer
{
    public function transform(PhpClassNode $phpClassNode, TransformationContext $context): Transformed|Untransformable
    {
        if ($phpClassNode->getReflection(Component::class)) {
            $context = new TransformationContext(
                TypeOwners::symbolOf($phpClassNode->getName()),
                $context->nameSpaceSegments,
                $context->optional,
            );
        }

        return parent::transform($phpClassNode, $context);
    }

    protected function getTypeScriptNode(
        PhpClassNode $phpClassNode,
        TransformationContext $context,
        ParsedClass|null $parsedClass = null,
    ): TypeScriptNode {
        $class = $phpClassNode->getName();

        if ($class === Component::class) {
            return new TypeScriptRaw("import('../component-nodes').ComponentNode");
        }

        $node = parent::getTypeScriptNode($phpClassNode, $context, $parsedClass);

        if (! $node instanceof TypeScriptObject
            || $phpClassNode->isAbstract() || ! Reflector::of($class)->isSubclassOf(Component::class)) {
            return $node;
        }

        foreach ($node->properties as $property) {
            if ($property->name instanceof TypeScriptIdentifier && $property->name->getName() === 'renderer') {
                $property->type = new TypeScriptLiteral(ComponentRenderers::registered()->wireKey($class));
            }
        }

        return $node;
    }

    protected function shouldTransform(PhpClassNode $phpClassNode): bool
    {
        return parent::shouldTransform($phpClassNode)
            && SourceNodeAttributes::current()->carries($phpClassNode, TypeScript::class);
    }

    /**
     * @return array{ParsedNameAndType|null, PhpClassNode}
     */
    protected function resolvePropertyAnnotation(
        PhpPropertyNode $phpPropertyNode,
        PhpClassNode $phpClassNode,
        ParsedClass|null $parsedClass,
    ): array {
        [$annotation, $source] = parent::resolvePropertyAnnotation($phpPropertyNode, $phpClassNode, $parsedClass);
        $type = $annotation?->type;

        if (! $type instanceof GenericTypeNode || ! in_array((string) $type->type, ['list', 'non-empty-list'], true)) {
            return [
                $annotation,
                $source,
            ];
        }

        $attributes = SourceNodeAttributes::current();

        if (! $attributes->carries($phpPropertyNode, DataCollectionOf::class)) {
            return [
                $annotation,
                $source,
            ];
        }

        $itemClass = $attributes->argument($phpPropertyNode, DataCollectionOf::class, 'class');
        assert(is_string($itemClass));

        // The attribute resolves the class in the file that declares it, including when the property comes from a trait.
        $list = new GenericTypeNode($type->type, [new IdentifierTypeNode($itemClass)]);

        return [
            new ParsedNameAndType($phpPropertyNode->getName(), $list),
            $source,
        ];
    }

    protected function isPropertyHidden(
        PhpPropertyNode $phpPropertyNode,
        PhpClassNode $phpClassNode,
        TypeScriptProperty $property,
    ): bool {
        return parent::isPropertyHidden(
            $phpPropertyNode,
            $phpClassNode,
            $property,
        ) || SourceNodeAttributes::current()->carries($phpPropertyNode, DataHidden::class);
    }
}
