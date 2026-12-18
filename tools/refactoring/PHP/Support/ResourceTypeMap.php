<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Domains\DomainModel;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\PhpDocParser\Ast\Type\ArrayTypeNode;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\NullableTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\PhpDocParser\Ast\Type\UnionTypeNode;

/**
 * The resource of every model, by the model's full name, read from each model's asResource(), and the doc types with
 * each model named as its resource.
 */
final readonly class ResourceTypeMap
{
    /**
     * @param  array<string, string>  $resources  the full name of each model's resource, by the model's full name
     */
    public function __construct(public array $resources) {}

    /**
     * The resource of every model of the tree.
     */
    public static function of(CodebaseTree $tree): self
    {
        $types = new TypeFamilyIndex($tree);
        $resources = [];

        foreach ($tree->nodesOf(ClassMethod::class, ['asResource']) as [, $method]) {
            $class = $method->getAttribute('parent');
            $name = $class instanceof Class_ ? $class->namespacedName?->toString() : null;
            $isModel = $name !== null && $types->isBelow($name, DomainModel::class);

            if ($isModel && $method->name->toString() === 'asResource' && $method->returnType instanceof Name) {
                $resources[$name] = CodebaseTree::resolvedNameOf($method->returnType);
            }
        }

        return new self($resources);
    }

    /**
     * The model whose resource the class is; null for a class that is no model's resource.
     */
    public function modelOf(string $resource): string|null
    {
        $model = array_search($resource, $this->resources, true);

        if ($model === false) {
            return null;
        }

        return $model;
    }

    /**
     * The type with each model named as its resource.
     */
    public function withResources(TypeNode $type): TypeNode
    {
        return self::mappedNames($type, fn (string $name): string => $this->resources[$name] ?? $name);
    }

    /**
     * The type with each class name given by the map; a name in small letters, such as int or list, stays.
     *
     * @param  TypeNode  $type
     * @param  callable(string): string  $map
     * @return TypeNode
     */
    public static function mappedNames(TypeNode $type, callable $map): TypeNode
    {
        return match (true) {
            $type instanceof IdentifierTypeNode => new IdentifierTypeNode(self::mappedName($type->name, $map)),
            $type instanceof GenericTypeNode => new GenericTypeNode(
                new IdentifierTypeNode(self::mappedName((string) $type->type, $map)),
                self::mappedEach($type->genericTypes, $map),
                $type->variances,
            ),
            $type instanceof NullableTypeNode => new NullableTypeNode(self::mappedNames($type->type, $map)),
            $type instanceof UnionTypeNode => new UnionTypeNode(self::mappedEach($type->types, $map)),
            $type instanceof ArrayTypeNode => new ArrayTypeNode(self::mappedNames($type->type, $map)),
            default => $type,
        };
    }

    /**
     * The class names the type holds.
     *
     * @param  TypeNode  $type
     * @return list<string>
     */
    public static function classNamesIn(TypeNode $type): array
    {
        return match (true) {
            $type instanceof IdentifierTypeNode => self::isClassName($type->name) ? [$type->name] : [],
            $type instanceof GenericTypeNode => [
                ...self::classNamesIn($type->type),
                ...array_merge(...array_map(self::classNamesIn(...), $type->genericTypes)),
            ],
            $type instanceof NullableTypeNode, $type instanceof ArrayTypeNode => self::classNamesIn($type->type),
            $type instanceof UnionTypeNode => array_merge(...array_map(self::classNamesIn(...), $type->types)),
            default => [],
        };
    }

    /**
     * Each of the types with its class names given by the map.
     *
     * @param  array<TypeNode>  $types
     * @param  callable(string): string  $map
     * @return list<TypeNode>
     */
    private static function mappedEach(array $types, callable $map): array
    {
        $mapped = [];

        foreach ($types as $type) {
            $mapped[] = self::mappedNames($type, $map);
        }

        return $mapped;
    }

    /**
     * The name given by the map when it names a class; a name in small letters, such as int or list, stays.
     *
     * @param  string  $name
     * @param  callable(string): string  $map
     * @return string
     */
    private static function mappedName(string $name, callable $map): string
    {
        if (self::isClassName($name)) {
            return $map($name);
        }

        return $name;
    }

    /**
     * Whether the name is a class's, not a type of the language such as int or list.
     */
    private static function isClassName(string $name): bool
    {
        return ! ctype_lower($name[0]);
    }
}
