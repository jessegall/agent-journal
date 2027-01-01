<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Casts\OptionCast;
use App\Engine\Options\Option;
use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Trait_;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Tests\Support\ScanCache\NodeIndex;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\DocumentationComment;

/**
 * Collects the saved types a file declares or names and the casts its promoted Options declare.
 *
 * @phpstan-type OptionProperty array{property: string, value: string, hasCast: bool}
 * @phpstan-type StoredType array{
 *     name: string, parent: string, isEnum: bool, isTrait: bool, traits: list<string>,
 *     casts: list<string>, holds: list<string>, options: list<OptionProperty>
 * }
 */
final readonly class StoredValueScan
{
    private function __construct(private DocumentNameResolver $names) {}

    /**
     * The storage facts for the named types in the supplied tree.
     *
     * @param  list<Node>  $statements
     * @return list<StoredType>
     */
    public static function factsOf(array $statements): array
    {
        $names = DocumentNameResolver::of($statements);
        $scan = new self($names);
        $facts = [];

        foreach (NodeIndex::findInstanceOf($statements, ClassLike::class) as $type) {
            if ($type->namespacedName === null) {
                continue;
            }

            if ($type instanceof Class_ || $type instanceof Trait_ || $type instanceof Enum_) {
                $facts[] = $scan->factsFor($type);
            }
        }

        return $facts;
    }

    /**
     * Which types this declaration casts and holds, and its promoted Options.
     *
     * @return StoredType
     */
    private function factsFor(Class_|Trait_|Enum_ $type): array
    {
        $parent = $type instanceof Class_ ? $type->extends : null;
        $casts = $type->getMethod('casts');
        $traits = [];
        $columns = [];

        foreach ($type->getTraitUses() as $use) {
            array_push($traits, ...array_map(CodebaseTree::resolvedNameOf(...), $use->traits));
        }

        foreach (NodeIndex::findInstanceOf($casts?->stmts ?? [], ClassConstFetch::class) as $reference) {
            $cast = self::classConstantOf($reference);

            if ($cast !== '') {
                $columns[] = $cast;
            }
        }

        [$holds, $options] = $this->propertiesOf($type);

        return [
            'name' => $type->namespacedName?->toString() ?? '',
            'parent' => $parent === null ? '' : CodebaseTree::resolvedNameOf($parent),
            'isEnum' => $type instanceof Enum_,
            'isTrait' => $type instanceof Trait_,
            'traits' => $traits,
            'casts' => array_values(array_unique($columns)),
            'holds' => array_values(array_unique($holds)),
            'options' => $options,
        ];
    }

    /**
     * The types of the public instance properties and any promoted Options they hold.
     *
     * @return array{list<string>, list<OptionProperty>}
     */
    private function propertiesOf(ClassLike $type): array
    {
        $holds = [];
        $options = [];

        foreach ($type->getProperties() as $property) {
            if ($property->isPublic() && ! $property->isStatic()) {
                $comment = $property->getDocComment();
                $documented = $comment === null ? null : DocumentationComment::propertyTypeOf($comment->getText());

                array_push($holds, ...$this->heldTypesOf($property->type, $documented, $property->attrGroups));
            }
        }

        $constructor = $type->getMethod('__construct');

        if ($constructor === null) {
            return [$holds, $options];
        }

        $comment = $constructor->getDocComment();
        $parameters = $comment === null ? [] : DocumentationComment::parameterTypeNodesOf($comment->getText());

        foreach ($constructor->params as $parameter) {
            $name = $parameter->var instanceof Variable ? $parameter->var->name : null;

            if (! $parameter->isPromoted() || ! $parameter->isPublic() || ! is_string($name)) {
                continue;
            }

            $inline = $parameter->getDocComment();
            $documented = $inline === null ? null : DocumentationComment::propertyTypeOf($inline->getText());
            $documented ??= $parameters[$name] ?? null;

            array_push($holds, ...$this->heldTypesOf($parameter->type, $documented, $parameter->attrGroups));

            $value = $this->optionValueOf($parameter, $documented);

            if ($value !== '' && ! self::hasAttribute($parameter->attrGroups, Hidden::class)) {
                $options[] = [
                    'property' => $name,
                    'value' => $value,
                    'hasCast' => self::hasValueCast($parameter, $value),
                ];
            }
        }

        return [$holds, $options];
    }

    /**
     * The classes a property holds according to its type, docblock and collection attribute.
     *
     * @param  Node|null  $native
     * @param  TypeNode|null  $documented
     * @param  list<Node\AttributeGroup>  $attributes
     * @return list<string>
     */
    private function heldTypesOf(Node|null $native, TypeNode|null $documented, array $attributes): array
    {
        if (self::hasAttribute($attributes, Hidden::class)) {
            return [];
        }

        $nativeNames = $native === null ? [] : NodeIndex::findInstanceOf([$native], Name::class);
        $types = array_map(CodebaseTree::resolvedNameOf(...), $nativeNames);

        if ($documented !== null) {
            $names = DocumentationComment::valueClassNamesIn($documented);

            array_push($types, ...array_map($this->names->fullNameOf(...), $names));
        }

        foreach ($attributes as $group) {
            foreach ($group->attrs as $attribute) {
                if (CodebaseTree::resolvedNameOf($attribute->name) === DataCollectionOf::class) {
                    $types[] = self::classConstantOf($attribute->args[0]->value ?? null);
                }
            }
        }

        return $types;
    }

    /**
     * The class an Option parameter names as its single documented value, or an empty string.
     */
    private function optionValueOf(Param $parameter, TypeNode|null $documented): string
    {
        if (! $parameter->type instanceof Name || CodebaseTree::resolvedNameOf($parameter->type) !== Option::class) {
            return '';
        }

        if (! $documented instanceof GenericTypeNode
            || $this->names->fullNameOf($documented->type->name) !== Option::class) {
            return '';
        }

        $value = $documented->genericTypes[0] ?? null;

        return count($documented->genericTypes) === 1 && $value instanceof IdentifierTypeNode
            ? $this->names->fullNameOf($value->name)
            : '';
    }

    /**
     * Whether an attribute casts this Option to its documented value.
     */
    private static function hasValueCast(Param $parameter, string $value): bool
    {
        foreach ($parameter->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $name = CodebaseTree::resolvedNameOf($attribute->name);

                if (($name === WithCast::class || $name === WithCastAndTransformer::class)
                    && self::classConstantOf($attribute->args[0]->value ?? null) === OptionCast::class
                    && self::classConstantOf($attribute->args[1]->value ?? null) === $value) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The full name of the class in a ::class reference, or an empty string for other expressions.
     */
    public static function classConstantOf(Node|null $node): string
    {
        if ($node instanceof ClassConstFetch && $node->class instanceof Name && $node->name instanceof Node\Identifier
            && strtolower($node->name->toString()) === 'class') {
            return CodebaseTree::resolvedNameOf($node->class);
        }

        return '';
    }

    /**
     * Whether the property names the given attribute.
     *
     * @param  list<Node\AttributeGroup>  $groups
     */
    private static function hasAttribute(array $groups, string $name): bool
    {
        foreach ($groups as $group) {
            if (array_any(
                $group->attrs,
                static fn (Attribute $attribute): bool => CodebaseTree::resolvedNameOf($attribute->name) === $name,
            )) {
                return true;
            }
        }

        return false;
    }
}
