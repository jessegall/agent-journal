<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Override;
use PhpParser\Comment\Doc;
use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\UnionType;
use PhpParser\PrettyPrinter\Standard;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\ResourceProperty;
use Tests\Architecture\Support\ResourceShapeReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\RelationApiWriter;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what ResourceShapeValidator finds: writes the constructor of every model's Resource from the model, each column
 * the model does not hide and each relation, a to-many one as a collection of the related Resources and a single one
 * as an Option of the related Resource, both empty when the relation was not loaded. A property that is no column or
 * relation is kept, before the relations, for a person to look at. Takes no arguments.
 */
final class ResourceShapeWriter extends RefactorTool
{
    /**
     * The PHP types a parameter names as they are, never as a class.
     */
    private const array BUILT_IN_TYPES = [
        'string',
        'int',
        'float',
        'bool',
        'array',
        'mixed',
        'null',
        'object',
        'iterable',
        'true',
        'false',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeResources(...),
        ];
    }

    /**
     * Writes the constructor of each model's Resource from the model.
     */
    private function writeResources(CodebaseTree $tree): void
    {
        $models = new RelationApiWriter($tree);

        foreach ($tree->nodesOf(Class_::class, 'extends') as [$file, $model]) {
            $modelName = $model->namespacedName?->toString();

            if ($modelName === null || ! $models->isModel($model)) {
                continue;
            }

            $resourceName = ResourceShapeReader::resourceOf($modelName);
            $resourceFile = $tree->declaringFileOf($resourceName);
            $resource = $tree->classDeclaration($resourceName);

            if ($resourceFile instanceof TreeFile && $resource instanceof ClassLike) {
                $properties = ResourceShapeReader::propertiesOf($model, $file->statements);

                $this->writeConstructor($resourceFile, $resource, $resourceName, $properties);
            }
        }
    }

    /**
     * Gives the Resource's constructor a parameter for each property, keeping the attributes of the parameters it had.
     *
     * @param  TreeFile  $file
     * @param  ClassLike  $resource
     * @param  string  $resourceName
     * @param  list<ResourceProperty>  $properties
     */
    private function writeConstructor(TreeFile $file, ClassLike $resource, string $resourceName, array $properties): void
    {
        $constructor = $resource->getMethod('__construct');

        if ($constructor === null) {
            return;
        }

        $existing = [];

        foreach ($constructor->params as $parameter) {
            $existing[self::nameOf($parameter)] = $parameter;
        }

        $expectedNames = array_map(static fn (ResourceProperty $property): string => $property->name, $properties);
        $extras = array_values(array_diff_key($existing, array_flip($expectedNames)));
        $columns = [];
        $relations = [];

        foreach ($properties as $property) {
            $parameter = self::parameterOf($property, $existing[$property->name] ?? null);

            if ($property->default === null) {
                $columns[] = $parameter;
            } else {
                $relations[] = $parameter;
            }
        }

        $parameters = [...$columns, ...$extras, ...$relations];
        $documentation = self::documentationOf($parameters, $properties, $constructor->getDocComment()?->getText());
        $isChanged = self::printed($parameters) !== self::printed(array_values($constructor->params))
            || $documentation !== $constructor->getDocComment()?->getText();

        if (! $isChanged) {
            return;
        }

        $constructor->params = $parameters;

        $constructor->setDocComment(new Doc($documentation));

        $this->importAll($file, $resourceName, $properties);

        $file->markChanged();
    }

    /**
     * The parameter of a property: the one the constructor had when it already says the same, else a new one with
     * its attributes.
     */
    private static function parameterOf(ResourceProperty $property, Param|null $existing): Param
    {
        $type = self::typeNodeOf($property->type);
        $default = $property->default === null ? null : new New_(new Name(self::madeClassOf($property->default)));
        $groups = array_values(array_filter($existing->attrGroups ?? [], self::isOwnAttribute(...)));

        if ($property->collectionOf !== null) {
            $resourceClass = new ClassConstFetch(new Name($property->collectionOf), 'class');
            $attribute = new Attribute(new Name('DataCollectionOf'), [new Arg($resourceClass)]);

            array_unshift($groups, new AttributeGroup([$attribute]));
        }

        $parameter = new Param(new Variable($property->name), $default, $type, flags: Modifiers::PUBLIC | Modifiers::READONLY, attrGroups: $groups);

        if ($existing instanceof Param && self::printed([$existing]) === self::printed([$parameter])) {
            return $existing;
        }

        return $parameter;
    }

    /**
     * The class a default such as new None() makes.
     */
    private static function madeClassOf(string $default): string
    {
        return trim(str_replace('new ', ' ', $default), ' ()');
    }

    /**
     * Whether an attribute group of a parameter is one a person gave it, not the collection attribute the tool writes.
     */
    private static function isOwnAttribute(AttributeGroup $group): bool
    {
        return $group->attrs[0]->name->getLast() !== 'DataCollectionOf';
    }

    /**
     * The type node of a type written as code.
     */
    private static function typeNodeOf(string $type): Identifier|Name|UnionType
    {
        $parts = explode('|', $type);
        $nodes = array_map(self::singleTypeNodeOf(...), $parts);

        return count($nodes) === 1 ? $nodes[0] : new UnionType($nodes);
    }

    /**
     * The type node of one PHP type or class name.
     */
    private static function singleTypeNodeOf(string $type): Identifier|Name
    {
        return in_array(strtolower($type), self::BUILT_IN_TYPES, true) ? new Identifier($type) : new Name($type);
    }

    /**
     * The constructor's doc comment: an @param line for each parameter, a property's with the type it documents, any
     * other with the type its old line gave.
     *
     * @param  list<Param>  $parameters
     * @param  list<ResourceProperty>  $properties
     * @param  string|null  $old
     * @return string
     */
    private static function documentationOf(array $parameters, array $properties, string|null $old): string
    {
        $documented = [];

        preg_match_all('/@param\s+(.+?)\s+\$(\w+)/', $old ?? 'none', $oldLines, PREG_SET_ORDER);

        foreach ($oldLines as [, $type, $name]) {
            $documented[$name] = $type;
        }

        foreach ($properties as $property) {
            $documented[$property->name] = $property->documentedType;
        }

        $lines = ['/**'];

        foreach ($parameters as $parameter) {
            $name = self::nameOf($parameter);
            $type = $documented[$name] ?? self::typeTextOf($parameter);

            $lines[] = "     * @param  {$type}  \${$name}";
        }

        $lines[] = '     */';

        return implode("\n", $lines);
    }

    /**
     * Imports every class the properties name, and the collection attribute, into the Resource's file.
     *
     * @param  TreeFile  $file
     * @param  string  $resourceName
     * @param  list<ResourceProperty>  $properties
     */
    private function importAll(TreeFile $file, string $resourceName, array $properties): void
    {
        $namespace = substr($resourceName, 0, (int) strrpos($resourceName, '\\'));

        foreach ($properties as $property) {
            foreach ($property->imports as $class) {
                $classNamespace = substr($class, 0, (int) strrpos($class, '\\'));

                if ($classNamespace !== $namespace) {
                    $file->import($class);
                }
            }

            if ($property->collectionOf !== null) {
                $file->import(DataCollectionOf::class);
            }
        }
    }

    /**
     * The name of a parameter.
     */
    private static function nameOf(Param $parameter): string
    {
        return $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : 'parameter';
    }

    /**
     * The declared type of a parameter as code; mixed for a parameter without one.
     */
    private static function typeTextOf(Param $parameter): string
    {
        $type = $parameter->type;

        return match (true) {
            $type instanceof UnionType => implode('|', array_map(self::partTextOf(...), $type->types)),
            $type instanceof Identifier, $type instanceof Name => $type->toString(),
            default => 'mixed',
        };
    }

    /**
     * One part of a union type as code.
     */
    private static function partTextOf(Node $part): string
    {
        return $part instanceof Identifier || $part instanceof Name ? $part->toString() : 'mixed';
    }

    /**
     * The parameters as code, to tell whether they changed.
     *
     * @param  list<Param>  $parameters
     * @return string
     */
    private static function printed(array $parameters): string
    {
        $printer = new Standard();

        return implode(', ', array_map($printer->prettyPrint(...), array_map(static fn (Param $parameter): array => [$parameter], $parameters)));
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'A Resource is given every column of its model and every relation, an Option of a related Resource or a collection of them; its own attributes and a property that is no column stay.',
                        new ResourceShapeWriter(),
                        [
                            'tests/Fixtures/RefactorTools/ResourceShapes/Models/Lamp.php',
                            'tests/Fixtures/RefactorTools/ResourceShapes/Models/Bulb.php',
                            'tests/Fixtures/RefactorTools/ResourceShapes/Resources/LampResource.php',
                            'tests/Fixtures/RefactorTools/ResourceShapes/Resources/BulbResource.php',
                        ],
                    ),
                ];
            }
        };
    }
}
