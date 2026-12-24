<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Options\Option;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\PhpDocParser\Ast\Type\ArrayShapeNode;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\NameNode;
use PHPStan\PhpDocParser\Ast\Type\NullableTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\PhpDocParser\Ast\Type\UnionTypeNode;

/**
 * Reads the properties a model's Resource holds from the parsed doc block of the model: every column it lets be written
 * and every accessor, unless the model hides it, then every relation, a to-many one as a collection of the related
 * Resources and a single one as an Option of the related Resource, both empty when the relation was not loaded. A model
 * that provides an API record gives a to-many one as an Option, so one that was not loaded never reads as empty. A
 * relation to a record of another domain is left out: that domain's API gives it.
 */
final readonly class ResourceShapeReader
{
    /**
     * The relation classes that hold many records.
     */
    private const array MANY_RELATIONS = ['HasMany', 'BelongsToMany', 'MorphMany', 'MorphToMany', 'HasManyThrough'];

    /**
     * The relation classes that hold one record of a known model.
     */
    private const array SINGLE_RELATIONS = ['BelongsTo', 'HasOne', 'MorphOne', 'HasOneThrough'];

    /**
     * The namespace every relation class stands in.
     */
    private const string RELATION_NAMESPACE = 'Illuminate\\Database\\Eloquent\\Relations';

    /**
     * The columns every model has that a saved record always holds, so their Resource property is never empty.
     */
    private const array SAVED_TIMES = ['created_at', 'updated_at'];

    /**
     * The classes an Option column of a model is documented as.
     */
    private const array OPTION_TYPES = ['Option', 'ClearableOption'];

    /**
     * The PHP type each of PHP's own doc types is declared as, by its name in small letters.
     */
    private const array DECLARED_TYPES = [
        'string' => 'string',
        'class-string' => 'string',
        'non-empty-string' => 'string',
        'numeric-string' => 'string',
        'lowercase-string' => 'string',
        'int' => 'int',
        'positive-int' => 'int',
        'negative-int' => 'int',
        'non-negative-int' => 'int',
        'non-positive-int' => 'int',
        'float' => 'float',
        'bool' => 'bool',
        'true' => 'true',
        'false' => 'false',
        'array' => 'array',
        'list' => 'array',
        'non-empty-list' => 'array',
        'non-empty-array' => 'array',
        'iterable' => 'iterable',
        'mixed' => 'mixed',
        'object' => 'object',
        'array-key' => 'int|string',
        'null' => 'null',
    ];

    /**
     * The types of a value a scope selects onto a record, such as a count or a position.
     */
    private const array SELECTED_TYPES = ['int', 'float', 'string', 'bool'];

    /**
     * The model bases a concrete model of a domain extends.
     */
    private const array MODEL_BASES = ['App\\Engine\\Domains\\RootModel', 'App\\Engine\\Domains\\ChildModel'];

    /**
     * Whether the class is a concrete model of a domain.
     */
    public static function isModel(Class_ $class): bool
    {
        $parent = $class->extends?->getAttribute('resolvedName', $class->extends)->toString();

        return in_array($parent, self::MODEL_BASES, true) && ! $class->isAbstract();
    }

    /**
     * The full name of the Resource a model makes: the same name in the Resources folder beside the Models folder.
     */
    public static function resourceOf(string $model): string
    {
        $names = new Name($model)->getParts();
        $last = array_key_last($names);

        foreach ($names as $index => $name) {
            if ($name === 'Models') {
                $names[$index] = 'Resources';
            }
        }

        $names[$last] .= 'Resource';

        return new Name($names)->toString();
    }

    /**
     * The properties the model's Resource holds: the id and every other id first, then the other columns, then the relations.
     *
     * @param  Class_  $model
     * @param  list<Node>  $statements  the statements of the model's file
     * @return list<ResourceProperty>
     */
    public static function propertiesOf(Class_ $model, array $statements): array
    {
        $names = DocumentNameResolver::of($statements);
        $relations = self::relationsOf($model);
        $hidden = self::hiddenColumnsOf($model);
        $documented = DocumentedPropertyReader::of($model);
        $accessors = self::accessorsOf($model);
        $isApiRecord = self::providesApiRecord($model);
        $columns = [];
        $related = [];

        foreach ($documented->types as $name => $type) {
            $isShown = ! in_array($name, $hidden, true);
            $isColumn = in_array($name, $documented->writable, true) || in_array($name, $accessors, true);

            $isForeign = isset($relations[$name]) && self::isForeignRelation($model, $type, $names);

            if ($isForeign) {
                continue;
            }

            if (isset($relations[$name])) {
                $properties = self::relationPropertyOf($name, $type, $relations[$name], $names);

                array_push($related, ...($isApiRecord ? array_map(self::asOption(...), $properties) : $properties));
            } elseif ($isShown && $isColumn) {
                $columns[] = self::columnPropertyOf($name, $type, $names);
            } elseif ($isShown && self::isSelectedValue($name, $type, $relations)) {
                $valueType = self::shortTypeOf($type);

                $columns[] = new ResourceProperty(Str::camel($name), 'Option', "Option<{$valueType}>", [Option::class]);
            }
        }

        [$ids, $others] = new Collection($columns)->partition(self::isId(...));

        return [...$ids->values()->all(), ...$others->values()->all(), ...$related];
    }

    /**
     * Whether the relation's type names a model that stands under another Models folder than the model itself.
     */
    private static function isForeignRelation(Class_ $model, TypeNode $type, DocumentNameResolver $names): bool
    {
        $owner = self::modelsFolderOf((string) $model->namespacedName?->toString());

        return array_any(
            self::classesIn($type, $names),
            static fn (string $class): bool => str_contains($class, '\\Models\\') && self::modelsFolderOf($class) !== $owner,
        );
    }

    /**
     * The namespace a model's Models folder stands in.
     */
    private static function modelsFolderOf(string $model): string
    {
        return Str::before($model, '\\Models\\');
    }

    /**
     * Whether the model's Resource is the record its domain's API gives back.
     */
    private static function providesApiRecord(Class_ $model): bool
    {
        return array_any(
            $model->implements,
            static fn (Name $name): bool => $name->getAttribute('resolvedName', $name)->toString() === ApiRecordProvider::class,
        );
    }

    /**
     * The property of a to-many relation as an Option of its collection; any other property as it is.
     */
    private static function asOption(ResourceProperty $property): ResourceProperty
    {
        if ($property->collectionOf === null) {
            return $property;
        }

        return new ResourceProperty(
            $property->name,
            'Option',
            "Option<{$property->documentedType}>",
            [Option::class, ...$property->imports],
            relatedModel: $property->relatedModel,
        );
    }

    /**
     * Whether a read-only property is a value a scope of the model selects, such as unread_count or tab_position: a plain
     * number, text or yes or no that is no count of a relation. The Resource holds it as an Option, filled when the scope
     * selected it.
     *
     * @param  string  $name
     * @param  TypeNode  $type
     * @param  array<string, string>  $relations
     * @return bool
     */
    private static function isSelectedValue(string $name, TypeNode $type, array $relations): bool
    {
        $counted = Str::camel(Str::beforeLast($name, '_count'));
        $isRelationCount = str_ends_with($name, '_count') && isset($relations[$counted]);

        return ! $isRelationCount && in_array(self::shortTypeOf($type), self::SELECTED_TYPES, true);
    }

    /**
     * Whether the property holds an id: the record's own or the id of another.
     */
    public static function isId(ResourceProperty $property): bool
    {
        return $property->name === 'id' || str_ends_with($property->name, 'Id');
    }

    /**
     * The properties the model works out with an accessor, by their snake case name.
     *
     * @param  Class_  $model
     * @return list<string>
     */
    private static function accessorsOf(Class_ $model): array
    {
        $accessors = [];

        foreach ($model->getMethods() as $method) {
            $type = $method->returnType;

            if ($type instanceof Name && $type->getLast() === 'Attribute') {
                $accessors[] = Str::snake($method->name->toString());
            }
        }

        return $accessors;
    }

    /**
     * The Resource property of a column: a list of its items for a collection of Data, an Option for a value the
     * column may not hold, else the column's own type.
     *
     * @param  string  $column
     * @param  TypeNode  $type
     * @param  DocumentNameResolver  $names
     * @return ResourceProperty
     */
    private static function columnPropertyOf(
        string $column,
        TypeNode $type,
        DocumentNameResolver $names,
    ): ResourceProperty {
        $name = Str::camel($column);
        $option = self::optionValueOf($type);
        $plain = $option ?? $type;
        $values = self::withoutNull($plain);
        $isNullable = count($values) < count(self::membersOf($plain)) && ! in_array($column, self::SAVED_TIMES, true);
        $documentedType = implode('|', array_map(self::shortTypeOf(...), $values));
        $classesImports = self::classesIn($plain, $names);
        $collected = self::dataCollectionItemOf($plain);

        if ($collected !== null && ! $isNullable) {
            $collectionOf = self::shortTypeOf($collected);

            return new ResourceProperty($name, 'array', "list<{$collectionOf}>", self::classesIn($collected, $names), $collectionOf);
        }

        if ($option !== null || $isNullable) {
            $optionImports = [Option::class, ...$classesImports];

            return new ResourceProperty($name, 'Option', "Option<{$documentedType}>", $optionImports);
        }

        $declared = implode('|', array_unique(array_map(self::declaredTypeOf(...), $values)));

        return new ResourceProperty($name, $declared, $documentedType, $classesImports);
    }

    /**
     * The type an Option column holds, none for a column that is no Option.
     */
    private static function optionValueOf(TypeNode $type): TypeNode|null
    {
        $isOption = $type instanceof GenericTypeNode && in_array(
            self::lastNameOf($type->type),
            self::OPTION_TYPES,
            true,
        );

        if ($isOption) {
            return $type->genericTypes[0];
        }

        return null;
    }

    /**
     * The item type of a collection of Data, none for any other type.
     */
    private static function dataCollectionItemOf(TypeNode $type): TypeNode|null
    {
        $isCollection = $type instanceof GenericTypeNode && self::lastNameOf($type->type) === 'DataCollection';

        if ($isCollection) {
            return $type->genericTypes[array_key_last($type->genericTypes)];
        }

        return null;
    }

    /**
     * The members of a union, or the type itself; a nullable type is its value and null.
     *
     * @param  TypeNode  $type
     * @return list<TypeNode>
     */
    private static function membersOf(TypeNode $type): array
    {
        return match (true) {
            $type instanceof UnionTypeNode => array_values($type->types),
            $type instanceof NullableTypeNode => [$type->type, new IdentifierTypeNode('null')],
            default => [$type],
        };
    }

    /**
     * The members of the type that are not null.
     *
     * @param  TypeNode  $type
     * @return list<TypeNode>
     */
    private static function withoutNull(TypeNode $type): array
    {
        return array_values(array_filter(self::membersOf($type), self::isNotNull(...)));
    }

    /**
     * Whether the type is anything but null.
     */
    private static function isNotNull(TypeNode $type): bool
    {
        return ! $type instanceof IdentifierTypeNode || strtolower($type->name) !== 'null';
    }

    /**
     * The PHP type a doc type is declared as: one of PHP's own doc types by the PHP type it narrows, a class by its
     * short name.
     */
    private static function declaredTypeOf(TypeNode $type): string
    {
        $base = match (true) {
            $type instanceof GenericTypeNode => $type->type,
            $type instanceof ArrayShapeNode => new IdentifierTypeNode('array'),
            default => $type,
        };

        if (! $base instanceof IdentifierTypeNode) {
            return 'mixed';
        }

        return self::DECLARED_TYPES[strtolower($base->name)] ?? self::lastNameOf($base);
    }

    /**
     * The doc type written with the short names of its classes.
     */
    private static function shortTypeOf(TypeNode $type): string
    {
        return match (true) {
            $type instanceof IdentifierTypeNode => self::lastNameOf($type),
            $type instanceof GenericTypeNode => self::shortGenericOf($type),
            $type instanceof UnionTypeNode => implode('|', array_map(self::shortTypeOf(...), $type->types)),
            $type instanceof NullableTypeNode => self::shortTypeOf($type->type).'|null',
            default => (string) $type,
        };
    }

    /**
     * A generic doc type written with the short names of its classes.
     */
    private static function shortGenericOf(GenericTypeNode $type): string
    {
        $arguments = implode(', ', array_map(self::shortTypeOf(...), $type->genericTypes));

        return self::lastNameOf($type->type)."<{$arguments}>";
    }

    /**
     * The Resource property of a relation: a collection of the related Resources, or an Option of one; none for a
     * relation whose related model the doc block does not name.
     *
     * @param  string  $name
     * @param  TypeNode  $type
     * @param  string  $relation
     * @param  DocumentNameResolver  $names
     * @return list<ResourceProperty>
     */
    private static function relationPropertyOf(
        string $name,
        TypeNode $type,
        string $relation,
        DocumentNameResolver $names,
    ): array {
        $isMany = in_array($relation, self::MANY_RELATIONS, true);
        $relatedType = self::relatedTypeOf($type, $isMany);
        $relatedModel = $relatedType instanceof IdentifierTypeNode ? $names->fullNameOf($relatedType->name) : 'none';
        $resource = self::resourceOf($relatedModel);
        $collectionOf = new Name($resource)->getLast();

        if (! in_array('Models', new Name($relatedModel)->getParts(), true)) {
            return [];
        }

        if ($isMany) {
            $imports = [Collection::class, $resource, $relatedModel, RelatedResourceOf::class];

            return [
                new ResourceProperty(
                    $name,
                    'Collection',
                    "Collection<int, {$collectionOf}>",
                    $imports,
                    $collectionOf,
                    $relatedModel,
                ),
            ];
        }

        $imports = [Option::class, $resource, $relatedModel, RelatedResourceOf::class];

        return [
            new ResourceProperty($name, 'Option', "Option<{$collectionOf}>", $imports, relatedModel: $relatedModel),
        ];
    }

    /**
     * The doc type of the related model: the last type a collection of a to-many relation holds, the value of a single
     * one.
     */
    private static function relatedTypeOf(TypeNode $type, bool $isMany): TypeNode
    {
        if ($isMany && $type instanceof GenericTypeNode) {
            return $type->genericTypes[array_key_last($type->genericTypes)];
        }

        return self::withoutNull($type)[0] ?? $type;
    }

    /**
     * Each relation method of the model by its name, with the short name of the relation class it returns.
     *
     * @param  Class_  $model
     * @return array<string, string>
     */
    private static function relationsOf(Class_ $model): array
    {
        $relations = [];

        foreach ($model->getMethods() as $method) {
            $relation = self::relationClassOf($method);

            if ($relation !== null) {
                $relations[$method->name->toString()] = $relation;
            }
        }

        return $relations;
    }

    /**
     * The short name of the relation class the method returns; none for a method that returns no relation of a known
     * model.
     */
    private static function relationClassOf(ClassMethod $method): string|null
    {
        $type = $method->returnType;

        if (! $type instanceof Name) {
            return null;
        }

        /**
         * @var Name $resolved
         */
        $resolved = $type->getAttribute('resolvedName', $type);
        $short = $resolved->getLast();
        $isRelation = $resolved->slice(0, -1)?->toString() === self::RELATION_NAMESPACE;
        $isKnown = in_array($short, [...self::MANY_RELATIONS, ...self::SINGLE_RELATIONS], true);

        if ($isRelation && $isKnown) {
            return $short;
        }

        return null;
    }

    /**
     * The columns the model hides from what it sends out.
     *
     * @param  Class_  $model
     * @return list<string>
     */
    private static function hiddenColumnsOf(Class_ $model): array
    {
        foreach ($model->getProperties() as $property) {
            $list = $property->props[0]->default;

            if ($property->props[0]->name->toString() === 'hidden' && $list instanceof Array_) {
                return array_values(array_map(self::textOf(...), $list->items));
            }
        }

        return [];
    }

    /**
     * The text of an item of a list of texts.
     */
    private static function textOf(mixed $item): string
    {
        if ($item?->value instanceof String_) {
            return $item->value->value;
        }

        return 'none';
    }

    /**
     * The full names of the classes a doc type names, PHP's own types left out.
     *
     * @param  TypeNode  $type
     * @param  DocumentNameResolver  $names
     * @return list<string>
     */
    private static function classesIn(TypeNode $type, DocumentNameResolver $names): array
    {
        $classes = [];

        foreach (self::identifiersIn($type) as $identifier) {
            if (! isset(self::DECLARED_TYPES[strtolower($identifier->name)])) {
                $classes[] = $names->fullNameOf($identifier->name);
            }
        }

        return $classes;
    }

    /**
     * Every name a doc type is built from.
     *
     * @param  TypeNode  $type
     * @return list<IdentifierTypeNode>
     */
    private static function identifiersIn(TypeNode $type): array
    {
        return match (true) {
            $type instanceof IdentifierTypeNode => [$type],
            $type instanceof GenericTypeNode => self::identifiersOfGeneric($type),
            $type instanceof UnionTypeNode => array_merge(...array_map(self::identifiersIn(...), $type->types)),
            $type instanceof NullableTypeNode => self::identifiersIn($type->type),
            default => [],
        };
    }

    /**
     * Every name a generic doc type is built from: its own and those of its arguments.
     *
     * @param  GenericTypeNode  $type
     * @return list<IdentifierTypeNode>
     */
    private static function identifiersOfGeneric(GenericTypeNode $type): array
    {
        $base = new IdentifierTypeNode((string) $type->type);
        $arguments = array_merge(...array_map(self::identifiersIn(...), $type->genericTypes));

        return [$base, ...$arguments];
    }

    /**
     * The last part of the name a doc type writes.
     */
    private static function lastNameOf(IdentifierTypeNode|NameNode $type): string
    {
        return DocumentNameResolver::nameOf((string) $type)->getLast();
    }
}
