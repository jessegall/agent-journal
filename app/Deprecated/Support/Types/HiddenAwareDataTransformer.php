<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Types;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Engine\Reflection\SourceNodeAttributeValidator;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden as DataHidden;
use Spatie\LaravelTypeScriptTransformer\LaravelData\Transformers\DataClassTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Spatie\TypeScriptTransformer\PhpNodes\PhpClassNode;
use Spatie\TypeScriptTransformer\PhpNodes\PhpPropertyNode;
use Spatie\TypeScriptTransformer\TypeResolvers\Data\ParsedClass;
use Spatie\TypeScriptTransformer\TypeResolvers\Data\ParsedNameAndType;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptProperty;
use App\Deprecated\Support\Types\SentValueTypeProcessor;
use App\Deprecated\Support\Types\RelatedResourceTypeProcessor;

/**
 * Turns the Data classes marked #[TypeScript] into TypeScript types, and keeps a property marked with Laravel Data's
 * #[Hidden] out of the type as well as off the wire, so an injected service never reaches the browser's types.
 *
 * @deprecated
 */
final class HiddenAwareDataTransformer extends DataClassTransformer
{
    public function __construct(private readonly SourceNodeAttributeValidator $attributes)
    {
        $valueTypes = array_diff(DataResolver::VALUE_TYPES, SentValueTypeProcessor::SENT_TYPES);
        $lazyTypes = array_values($valueTypes);

        parent::__construct(customLazyTypes: $lazyTypes);
    }

    protected function classPropertyProcessors(): array
    {
        return [
            new SentValueTypeProcessor(),
            new RelatedResourceTypeProcessor(),
            ...parent::classPropertyProcessors(),
        ];
    }

    protected function shouldTransform(PhpClassNode $phpClassNode): bool
    {
        return parent::shouldTransform($phpClassNode)
            && $this->attributes->carries($phpClassNode, TypeScript::class);
    }

    /**
     * @return array{ParsedNameAndType|null, PhpClassNode}
     */
    protected function resolvePropertyAnnotation(
        PhpPropertyNode $phpPropertyNode,
        PhpClassNode $phpClassNode,
        ParsedClass|null $parsedClass = null,
    ): array {
        [$annotation, $source] = parent::resolvePropertyAnnotation($phpPropertyNode, $phpClassNode, $parsedClass);
        $type = $annotation?->type;

        if (! $this->isListOfData($type, $phpPropertyNode)) {
            return [
                $annotation,
                $source,
            ];
        }

        $itemClass = $this->attributes->argument($phpPropertyNode, DataCollectionOf::class, 'class');
        assert(is_string($itemClass));

        // The attribute resolves the class in the file that declares it, including when the property comes from a trait.
        $list = new GenericTypeNode($type->type, [new IdentifierTypeNode($itemClass)]);

        return [
            new ParsedNameAndType($phpPropertyNode->getName(), $list),
            $source,
        ];
    }

    /**
     * Whether the property is a list typed by its DataCollectionOf attribute.
     *
     * @phpstan-assert-if-true GenericTypeNode $type
     */
    private function isListOfData(mixed $type, PhpPropertyNode $phpPropertyNode): bool
    {
        if ($this->isNotGenericList($type)) {
            return false;
        }

        return $this->attributes->carries($phpPropertyNode, DataCollectionOf::class);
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
        ) || $this->attributes->carries($phpPropertyNode, DataHidden::class);
    }

    /** @phpstan-assert-if-false =\PHPStan\PhpDocParser\Ast\Type\GenericTypeNode $type */
    private function isNotGenericList(mixed $type): bool
    {
        return ! $type instanceof GenericTypeNode || ! in_array((string) $type->type, ['list', 'non-empty-list'], true);
    }
}
