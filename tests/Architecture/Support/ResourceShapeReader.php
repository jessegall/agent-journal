<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Collection;
use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\UseItem;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Reads the properties a model's Resource holds: every column of the model's generated doc block that the model does
 * not hide, then every relation, a to-many one as a collection of the related Resources and a single one as an Option of
 * the related Resource, both empty when the relation was not loaded.
 */
final readonly class ResourceShapeReader
{
    /**
     * The relation classes that hold many records.
     */
    private const array MANY_RELATIONS = [
        'HasMany',
        'BelongsToMany',
        'MorphMany',
        'MorphToMany',
        'HasManyThrough',
    ];

    /**
     * The relation classes that hold one record of a known model.
     */
    private const array SINGLE_RELATIONS = [
        'BelongsTo',
        'HasOne',
        'MorphOne',
        'HasOneThrough',
    ];

    /**
     * The namespace every relation class stands in.
     */
    private const string RELATION_NAMESPACE = 'Illuminate\\Database\\Eloquent\\Relations\\';

    /**
     * The columns every model has that a saved record always holds, so their Resource property is never empty.
     */
    private const array SAVED_TIMES = [
        'created_at',
        'updated_at',
    ];

    /**
     * The PHP type each doc-only type narrows.
     */
    private const array DECLARED_TYPES = [
        'class-string' => 'string',
        'non-empty-string' => 'string',
        'numeric-string' => 'string',
        'lowercase-string' => 'string',
        'positive-int' => 'int',
        'negative-int' => 'int',
        'non-negative-int' => 'int',
        'non-positive-int' => 'int',
        'int' => 'int',
        'list' => 'array',
        'non-empty-list' => 'array',
        'non-empty-array' => 'array',
        'array' => 'array',
    ];

    /**
     * The names of PHP's own types, which no import names.
     */
    private const array BUILT_IN_TYPES = [
        'string',
        'int',
        'float',
        'bool',
        'array',
        'mixed',
        'null',
        'list',
        'object',
        'true',
        'false',
        'iterable',
        'array-key',
        'class-string',
        'non-empty-string',
        'numeric-string',
        'lowercase-string',
        'positive-int',
        'negative-int',
        'non-negative-int',
        'non-positive-int',
        'non-empty-list',
        'non-empty-array',
    ];

    /**
     * The model bases a concrete model of a domain extends.
     */
    private const array MODEL_BASES = [
        'App\\Engine\\Domains\\RootModel',
        'App\\Engine\\Domains\\ChildModel',
    ];

    /**
     * Whether the class is a concrete model of a domain.
     */
    public static function isModel(Class_ $class): bool
    {
        $parent = $class->extends?->getAttribute('resolvedName', $class->extends)->toString();

        return in_array($parent, self::MODEL_BASES, true) && ! $class->isAbstract();
    }

    /**
     * The full name of the Resource a model makes, by the place the domain keeps Resources.
     */
    public static function resourceOf(string $model): string
    {
        return str_replace('\\Models\\', '\\Resources\\', $model).'Resource';
    }

    /**
     * The properties the model's Resource holds, in the order of the model's doc block: the columns, then the relations.
     *
     * @param  list<Node>  $statements  the statements of the model's file
     * @return list<ResourceProperty>
     */
    public static function propertiesOf(Class_ $model, array $statements): array
    {
        $imports = self::importsOf($statements);
        $relations = self::relationsOf($model);
        $hidden = self::hiddenColumnsOf($model);
        $columns = [];
        $related = [];

        $writable = self::writablePropertiesOf($model);

        foreach (self::documentedPropertiesOf($model) as $name => $type) {
            if (isset($relations[$name])) {
                foreach (self::relationPropertyOf($name, $type, $relations[$name], $imports) as $property) {
                    $related[] = $property;
                }
            } elseif (self::isColumn($name, $hidden) && in_array($name, $writable, true)) {
                $columns[] = self::columnPropertyOf($name, $type, $imports);
            }
        }

        return [...$columns, ...$related];
    }

    /**
     * Each property the model's doc block names with its type; of a property read and written apart, the type read.
     *
     * @return array<string, string>
     */
    private static function documentedPropertiesOf(Class_ $model): array
    {
        $comment = $model->getDocComment()?->getText() ?? 'none';
        $properties = [];

        preg_match_all('/@property(-read|-write)?\s+(.+?)\s+\$(\w+)\s*$/m', $comment, $lines, PREG_SET_ORDER);

        foreach ($lines as [, $access, $type, $name]) {
            if ($access !== '-write' || ! isset($properties[$name])) {
                $properties[$name] = $access === '-write' ? $properties[$name] ?? $type : $type;
            }
        }

        return $properties;
    }

    /**
     * The properties the doc block lets be written, and those an accessor works out: a property only read, such as a
     * value a scope selects, is none.
     *
     * @return list<string>
     */
    private static function writablePropertiesOf(Class_ $model): array
    {
        $comment = $model->getDocComment()?->getText() ?? 'none';

        preg_match_all('/@property(?:-write)?\s+.+?\s+\$(\w+)\s*$/m', $comment, $lines);

        return array_values(array_unique([...$lines[1], ...self::accessorsOf($model)]));
    }

    /**
     * The properties the model works out with an accessor, by their snake case name.
     *
     * @return list<string>
     */
    private static function accessorsOf(Class_ $model): array
    {
        $accessors = [];

        foreach ($model->getMethods() as $method) {
            $type = $method->returnType;
            $isAccessor = $type instanceof Name && $type->getLast() === 'Attribute';

            if ($isAccessor) {
                $accessors[] = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $method->name->toString()));
            }
        }

        return $accessors;
    }

    /**
     * Whether the documented property is a column the Resource holds: neither hidden nor a count of a relation.
     *
     * @param  list<string>  $hidden
     * @return bool
     */
    private static function isColumn(string $name, array $hidden): bool
    {
        return ! in_array($name, $hidden, true) && ! str_ends_with($name, '_count');
    }

    /**
     * The Resource property of a column: an Option of a value the column may not hold.
     *
     * @param  array<string, string>  $imports
     * @return ResourceProperty
     */
    private static function columnPropertyOf(string $column, string $type, array $imports): ResourceProperty
    {
        $name = lcfirst(str_replace('_', '', ucwords($column, '_')));
        $isOptionColumn = preg_match('/^\\\\?(?:[\w\\\\]*\\\\)?(?:Clearable)?Option<(.+)>$/', $type, $option) === 1;
        $plain = $isOptionColumn ? $option[1] : $type;
        $parts = explode('|', $plain);
        $values = array_values(array_diff($parts, ['null']));
        $valueType = implode('|', array_map(self::shortNameOf(...), $values));
        $classes = self::classesIn($plain, $imports);
        $isNullable = count($values) < count($parts) && ! in_array($column, self::SAVED_TIMES, true);

        $isDataCollection = preg_match('/^(?:[\w\\\\]*\\\\)?DataCollection<\s*\w+\s*,\s*(.+)>$/', $plain, $collection) === 1;

        if ($isDataCollection && ! $isNullable) {
            $item = self::shortNameOf(ltrim($collection[1], '\\'));
            $itemClass = self::fullNameOf(ltrim($collection[1], '\\'), $imports);

            return new ResourceProperty($name, 'array', "list<{$item}>", [$itemClass], $item);
        }

        if ($isOptionColumn || $isNullable) {
            return new ResourceProperty($name, 'Option', "Option<{$valueType}>", [Option::class, None::class, ...$classes], default: 'new None()');
        }

        $declared = implode('|', array_unique(array_map(self::declaredTypeOf(...), explode('|', $valueType))));

        return new ResourceProperty($name, $declared, $valueType, $classes);
    }

    /**
     * The PHP type a doc type is declared as: a doc type such as class-string<X> or list<X> by the PHP type it narrows.
     */
    private static function declaredTypeOf(string $type): string
    {
        $plain = preg_replace('/<.*>$/', '', $type) ?? $type;

        return self::DECLARED_TYPES[strtolower($plain)] ?? $plain;
    }

    /**
     * The Resource property of a relation: a collection of the related Resources, or an Option of one; none for a
     * relation whose related model the doc block does not name.
     *
     * @param  array<string, string>  $imports
     * @return list<ResourceProperty>
     */
    private static function relationPropertyOf(string $name, string $type, string $relation, array $imports): array
    {
        $isMany = in_array($relation, self::MANY_RELATIONS, true);
        $related = $isMany ? preg_replace('/^.*<\s*\w+\s*,\s*(.+)>$/', '$1', $type) : str_replace('|null', '', $type);
        $model = self::fullNameOf(ltrim((string) $related, '\\'), $imports);
        $resource = self::resourceOf($model);
        $resourceName = self::shortNameOf($resource);

        if (! str_contains($model, '\\Models\\')) {
            return [];
        }

        if ($isMany) {
            return [
                new ResourceProperty($name, 'Collection', "Collection<int, {$resourceName}>", [Collection::class, $resource], $resourceName, 'new Collection()'),
            ];
        }

        return [
            new ResourceProperty($name, 'Option', "Option<{$resourceName}>", [Option::class, None::class, $resource], default: 'new None()'),
        ];
    }

    /**
     * Each relation method of the model by its name, with the short name of the relation class it returns.
     *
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
        $name = $type instanceof Name ? $type->getAttribute('resolvedName', $type)->toString() : 'none';
        $short = self::shortNameOf($name);
        $isRelation = str_starts_with(ltrim($name, '\\'), self::RELATION_NAMESPACE);
        $isKnown = in_array($short, [...self::MANY_RELATIONS, ...self::SINGLE_RELATIONS], true);

        return $isRelation && $isKnown ? $short : null;
    }

    /**
     * The columns the model hides from what it sends out.
     *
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
        return $item?->value instanceof String_ ? $item->value->value : 'none';
    }

    /**
     * The full names of the classes a doc type names.
     *
     * @param  array<string, string>  $imports
     * @return list<string>
     */
    private static function classesIn(string $type, array $imports): array
    {
        $names = preg_split('/[|<>,\s]+/', $type, flags: PREG_SPLIT_NO_EMPTY) ?: [];
        $classes = array_filter($names, self::isClassName(...));

        return array_values(array_map(static fn (string $name): string => self::fullNameOf(ltrim($name, '\\'), $imports), $classes));
    }

    /**
     * Whether a name in a doc type is a class rather than one of PHP's own types.
     */
    private static function isClassName(string $name): bool
    {
        return ! in_array(strtolower($name), self::BUILT_IN_TYPES, true) && ! is_numeric($name);
    }

    /**
     * The full name a name of the model's file stands for: its import, or itself when it is written in full.
     *
     * @param  array<string, string>  $imports
     * @return string
     */
    private static function fullNameOf(string $name, array $imports): string
    {
        if (str_contains($name, '\\')) {
            return $name;
        }

        return $imports[strtolower($name)] ?? ($imports['@namespace'] ?? 'none').'\\'.$name;
    }

    /**
     * The last part of a class name.
     */
    private static function shortNameOf(string $name): string
    {
        $parts = explode('\\', $name);

        return end($parts);
    }

    /**
     * The file's imports by the lower-case name it uses for each, and its namespace under @namespace.
     *
     * @param  list<Node>  $statements
     * @return array<string, string>
     */
    private static function importsOf(array $statements): array
    {
        $namespace = NodeIndex::findFirstInstanceOf($statements, Namespace_::class);
        $imports = ['@namespace' => $namespace?->name?->toString() ?? 'none'];

        foreach (NodeIndex::findInstanceOf($statements, UseItem::class) as $item) {
            $imports[strtolower($item->getAlias()->toString())] = $item->name->toString();
        }

        return $imports;
    }
}
