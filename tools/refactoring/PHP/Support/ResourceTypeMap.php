<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Domains\DomainModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Interface_;
use PHPStan\PhpDocParser\Ast\Type\ArrayTypeNode;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\NullableTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\PhpDocParser\Ast\Type\UnionTypeNode;

/**
 * The resource of every model, by the model's full name, read from each model's asResource(), the contract other domains
 * get a resource as, and the doc types with each model named as its resource.
 */
final readonly class ResourceTypeMap
{
    /**
     * @param  array<string, string>  $resources  the full name of each model's resource, by the model's full name
     * @param  array<string, string>  $contracts  the full name of the API record a resource is outside its domain, by the resource's full name
     */
    public function __construct(public array $resources, private array $contracts = []) {}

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

        $contracts = [];

        foreach ($resources as $resource) {
            foreach (self::contractOf($tree, $types, $resource) as $contract) {
                $contracts[$resource] = $contract;
            }
        }

        return new self($resources, $contracts);
    }

    /**
     * The name a model or its resource has outside its domain: the contract of the resource when it has one, else the
     * resource; none for any other class.
     *
     * @param  string  $class
     * @return Option<string>
     */
    public function foreignNameOf(string $class): Option
    {
        $resource = $this->resources[$class] ?? $class;

        if (isset($this->contracts[$resource])) {
            return new Some($this->contracts[$resource]);
        }

        return Option::fromArraysValue($this->resources, $class);
    }

    /**
     * The first interface the resource names that is an API record; none for a resource other domains get as it is.
     *
     * @param  CodebaseTree  $tree
     * @param  TypeFamilyIndex  $types
     * @param  string  $resource
     * @return Option<string>
     */
    private static function contractOf(CodebaseTree $tree, TypeFamilyIndex $types, string $resource): Option
    {
        $class = $tree->classDeclaration($resource);

        foreach ($class instanceof Class_ ? $class->implements : [] as $interface) {
            $name = CodebaseTree::resolvedNameOf($interface);

            if ($types->isBelow($name, ApiRecord::class)) {
                return new Some(self::widestContractOf($tree, $types, $name));
            }
        }

        return new None();
    }

    /**
     * The contract with the fewest facts among the one named and those it extends, as a link to a record needs no more.
     */
    private static function widestContractOf(CodebaseTree $tree, TypeFamilyIndex $types, string $contract): string
    {
        $declaration = $tree->classDeclaration($contract);

        foreach ($declaration instanceof Interface_ ? $declaration->extends : [] as $extended) {
            $name = CodebaseTree::resolvedNameOf($extended);

            if ($name !== ApiRecord::class && $types->isBelow($name, ApiRecord::class)) {
                return self::widestContractOf($tree, $types, $name);
            }
        }

        return $contract;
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
