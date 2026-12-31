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
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\UnionType;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use PhpParser\PrettyPrinter\Standard;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\ResourceProperty;
use Tests\Architecture\Support\ResourceShapeReader;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodePrinter;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RelationApiWriter;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Tools\CodeGenerator;

/**
 * Fixes what ResourceShapeValidator finds: writes every model's Resource, marked #[Generated], from the model: the id and
 * every other id first, then each other column the model does not hide, then each relation marked #[RelatedResourceOf],
 * a to-many one a collection of the related Resources and a single one an Option of the related Resource. A relation the
 * model no longer has goes; any other property that is no column or relation is kept last, for a user to look at. Takes
 * no arguments.
 */
final class ResourceShapeWriter extends CodeGenerator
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

    /**
     * The short names of the model bases, which every model's file names.
     */
    private const array MODEL_BASE_NAMES = ['RootModel', 'ChildModel'];

    /**
     * The attributes the tool writes on a parameter itself, by their short names.
     */
    private const array WRITTEN_ATTRIBUTES = ['DataCollectionOf', 'RelatedResourceOf'];

    /**
     * The rules of an id, by their short names. A Resource is made from its model alone and never validated, so it
     * carries none.
     */
    private const array ID_RULES = ['ExternalId', 'Ulid', 'Uuid'];

    /**
     * The type of an Option whose fact may not have been selected at all.
     */
    private const string SELECTED_OPTION = 'Option|Optional';

    /**
     * The file of every Resource the steps wrote, for the generator to hand back.
     *
     * @var list<TreeFile>
     */
    private array $resourceFiles = [];

    // ----------[ Generator ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'resource-shapes';
    }

    /**
     * Gives every Resource of a model with the code the steps before wrote for it.
     *
     * @param  CodebaseTree  $tree
     * @return array<string, string>
     */
    #[Override]
    protected function generate(CodebaseTree $tree): array
    {
        $files = [];

        foreach ($this->resourceFiles as $file) {
            $files[$file->path] = $file->committedCode();
        }

        return $files;
    }

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->writeResources(...), UnusedImportDropper::class, $this->writeGenerated(...)];
    }

    /**
     * Writes each model's Resource from the model and marks it generated.
     */
    private function writeResources(CodebaseTree $tree): void
    {
        foreach ($this->resourcesOf($tree) as [$resourceFile, $resource, $resourceName, $properties]) {
            $this->resourceFiles[] = $resourceFile;

            $this->writeConstructor($resourceFile, $resource, $resourceName, $properties);

            $this->markGenerated($resourceFile, $resource);
        }
    }

    /**
     * Every model's Resource: its file, its class, its name and the properties the model gives it.
     *
     * @param  CodebaseTree  $tree
     * @return list<array{TreeFile, ClassLike, string, list<ResourceProperty>}>
     */
    private function resourcesOf(CodebaseTree $tree): array
    {
        $models = new RelationApiWriter($tree);
        $resources = [];

        foreach ($tree->nodesOf(Class_::class, self::MODEL_BASE_NAMES) as [$file, $model]) {
            $modelName = $model->namespacedName?->toString();

            if ($modelName === null || ! $models->isModel($model)) {
                continue;
            }

            $resourceName = ResourceShapeReader::resourceOf($modelName);
            $resourceFile = $tree->declaringFileOf($resourceName);
            $resource = $tree->classDeclaration($resourceName);

            if ($resourceFile instanceof TreeFile && $resource instanceof ClassLike) {
                $properties = ResourceShapeReader::propertiesOf($model, $file->statements);

                $resources[] = [$resourceFile, $resource, $resourceName, $properties];
            }
        }

        return $resources;
    }

    /**
     * Puts #[Generated] with the generator's key first on the Resource, when it does not carry it yet.
     */
    private function markGenerated(TreeFile $file, ClassLike $resource): void
    {
        foreach ($resource->attrGroups as $group) {
            if ($group->attrs[0]->name->getLast() === 'Generated') {
                return;
            }
        }

        $key = new Arg(new String_(self::key()));

        array_unshift($resource->attrGroups, new AttributeGroup([new Attribute(new Name('Generated'), [$key])]));

        $file->import(self::ATTRIBUTE);

        $file->markChanged();
    }

    /**
     * Gives the Resource's constructor a parameter for each property, keeping the attributes of the parameters it had.
     *
     * @param  TreeFile  $file
     * @param  ClassLike  $resource
     * @param  string  $resourceName
     * @param  list<ResourceProperty>  $properties
     */
    private function writeConstructor(
        TreeFile $file,
        ClassLike $resource,
        string $resourceName,
        array $properties,
    ): void {
        if ($properties === []) {
            return;
        }

        $constructor = $resource->getMethod('__construct') ?? self::addedConstructor($resource);

        $existing = [];

        foreach ($constructor->params as $parameter) {
            $existing[self::nameOf($parameter)] = self::withoutIdRules($parameter);
        }

        $expectedNames = array_map(static fn (ResourceProperty $property): string => $property->name, $properties);
        $unknown = array_diff_key($existing, array_flip($expectedNames));
        $extras = array_values(array_filter($unknown, self::isKept(...)));
        $columns = [];
        $relations = [];

        foreach ($properties as $property) {
            $parameter = self::parameterOf($property, $existing[$property->name] ?? null);

            if ($property->relatedModel === null) {
                $columns[] = $parameter;
            } else {
                $relations[] = $parameter;
            }
        }

        $parameters = [...$columns, ...$relations, ...$extras];

        $documentation = self::documentationOf($parameters, $properties, $constructor->getDocComment()?->getText());

        $isCollapsed = self::isCollapsed($constructor);
        $isChanged = $isCollapsed
            || self::printed($parameters) !== self::printed(array_values($constructor->params))
            || $documentation !== $constructor->getDocComment()?->getText();

        if (! $isChanged) {
            return;
        }

        $constructor->params = $parameters;

        $comments = $documentation === null ? [] : [new Doc($documentation)];

        $constructor->setAttribute('comments', $comments);

        if ($isCollapsed) {
            self::layOutAgain($resource, $constructor);
        }

        $this->importAll($file, $resourceName, $properties);

        $file->markChanged();
    }

    /**
     * Whether two parameters of the constructor stand on one line.
     */
    private static function isCollapsed(ClassMethod $constructor): bool
    {
        $lines = array_map(static fn (Param $parameter): int => $parameter->getStartLine(), $constructor->params);

        return count($lines) !== count(array_unique($lines));
    }

    /**
     * Puts a copy of the constructor in its place that is printed afresh, one parameter a line.
     */
    private static function layOutAgain(ClassLike $resource, ClassMethod $constructor): void
    {
        $subNodes = [
            'flags' => $constructor->flags,
            'params' => $constructor->params,
        ];
        $attributes = [
            'comments' => $constructor->getComments(),
            CodePrinter::PROMOTING => true,
        ];
        $fresh = new ClassMethod('__construct', $subNodes, $attributes);
        $position = array_search($constructor, $resource->stmts, true);

        new NodeTraverser(self::originDropper())->traverse($fresh->params);

        $resource->stmts[$position] = $fresh;
    }

    /**
     * A visitor that forgets how each node was written, so it is printed afresh.
     */
    private static function originDropper(): NodeVisitorAbstract
    {
        return new class extends NodeVisitorAbstract
        {
            #[Override]
            public function enterNode(Node $node): null
            {
                $node->setAttribute('origNode', null);

                return null;
            }
        };
    }

    /**
     * Gives a Resource that is still empty the constructor to write the properties in.
     */
    private static function addedConstructor(ClassLike $resource): ClassMethod
    {
        $constructor = new ClassMethod('__construct', ['flags' => Modifiers::PUBLIC]);
        $constructor->setAttribute(CodePrinter::PROMOTING, true);
        $resource->stmts[] = $constructor;

        return $constructor;
    }

    /**
     * The parameter of a property: the one the constructor had when it already says the same, else a new one with
     * its attributes.
     */
    private static function parameterOf(ResourceProperty $property, Param|null $existing = null): Param
    {
        $type = self::typeNodeOf(self::keepsSelection($property, $existing) ? self::SELECTED_OPTION : $property->type);
        $groups = array_values(array_filter($existing->attrGroups ?? [], self::isCustomAttribute(...)));

        if ($property->collectionOf !== null) {
            array_unshift($groups, self::attributeOf('DataCollectionOf', $property->collectionOf));
        }

        if ($property->relatedModel !== null) {
            $modelName = new Name($property->relatedModel)->getLast();

            array_unshift($groups, self::attributeOf('RelatedResourceOf', $modelName));
        }

        $flags = Modifiers::PUBLIC | Modifiers::READONLY;
        $parameter = new Param(new Variable($property->name), null, $type, flags: $flags, attrGroups: $groups);

        if ($existing instanceof Param && self::printed([$existing]) === self::printed([$parameter])) {
            return $existing;
        }

        return $parameter;
    }

    /**
     * Whether a user declared the Option so that a fact that was not selected stays apart from one that is none.
     */
    private static function keepsSelection(ResourceProperty $property, Param|null $existing = null): bool
    {
        return $property->type === 'Option' && $existing !== null
            && self::typeTextOf($existing) === self::SELECTED_OPTION;
    }

    /**
     * The parameter without the rules of an id.
     */
    private static function withoutIdRules(Param $parameter): Param
    {
        $kept = array_filter(
            $parameter->attrGroups,
            static fn (AttributeGroup $group): bool => ! in_array(
                $group->attrs[0]->name->getLast(),
                self::ID_RULES,
                true,
            ),
        );

        if (count($kept) === count($parameter->attrGroups)) {
            return $parameter;
        }

        $bare = clone $parameter;

        $bare->attrGroups = array_values($kept);

        return $bare;
    }

    /**
     * The attribute group of an attribute that names one class, such as #[DataCollectionOf(TaskResource::class)].
     */
    private static function attributeOf(string $attribute, string $class): AttributeGroup
    {
        $classConstant = new ClassConstFetch(new Name($class), 'class');

        return new AttributeGroup([new Attribute(new Name($attribute), [new Arg($classConstant)])]);
    }

    /**
     * Whether an attribute group of a parameter is one a user gave it, not an attribute the tool writes.
     */
    private static function isCustomAttribute(AttributeGroup $group): bool
    {
        return ! in_array($group->attrs[0]->name->getLast(), self::WRITTEN_ATTRIBUTES, true);
    }

    /**
     * Whether a parameter the model gives no property for stays: one a user declared, never a relation the tool wrote.
     */
    private static function isKept(Param $parameter): bool
    {
        $customGroups = array_filter($parameter->attrGroups, self::isCustomAttribute(...));

        return count($customGroups) === count($parameter->attrGroups);
    }

    /**
     * The type node of a type written as code.
     */
    private static function typeNodeOf(string $type): Identifier|Name|UnionType
    {
        $types = explode('|', $type);
        $nodes = array_map(self::singleTypeNodeOf(...), $types);

        if (count($nodes) === 1) {
            return $nodes[0];
        }

        return new UnionType($nodes);
    }

    /**
     * The type node of one PHP type or class name.
     */
    private static function singleTypeNodeOf(string $type): Identifier|Name
    {
        if (in_array(strtolower($type), self::BUILT_IN_TYPES, true)) {
            return new Identifier($type);
        }

        return new Name($type);
    }

    /**
     * The constructor's doc comment: an @param line for each parameter, a property's with the type it documents, any
     * other with the type its old line gave. What an old line says about its parameter stays. Null when no line says more
     * than the signature.
     *
     * @param  list<Param>  $parameters
     * @param  list<ResourceProperty>  $properties
     * @param  string|null  $old
     * @return string|null
     */
    private static function documentationOf(array $parameters, array $properties, string|null $old = null): string|null
    {
        $documented = [];
        $descriptions = [];

        preg_match_all('/@param\s+(.+?)\s+\$(\w+)([^\n]*)/', $old ?? 'none', $oldLines, PREG_SET_ORDER);

        foreach ($oldLines as [, $type, $name, $description]) {
            $documented[$name] = $type;

            $descriptions[$name] = array_filter([trim($description)]);
        }

        foreach ($properties as $property) {
            $documented[$property->name] = $property->documentedType;
        }

        $lines = ['/**'];
        $saysMore = false;

        foreach ($parameters as $parameter) {
            $name = self::nameOf($parameter);
            $type = $documented[$name] ?? self::typeTextOf($parameter);

            if (self::typeTextOf($parameter) === self::SELECTED_OPTION && ! str_ends_with($type, '|Optional')) {
                $type .= '|Optional';
            }

            $saysMore = $saysMore || $type !== self::typeTextOf($parameter) || ($descriptions[$name] ?? []) !== [];

            $words = ['     * @param', $type, "\${$name}", ...($descriptions[$name] ?? [])];

            $lines[] = implode('  ', $words);
        }

        $lines[] = '     */';

        if (! $saysMore) {
            return null;
        }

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
        if ($parameter->var instanceof Variable && is_string($parameter->var->name)) {
            return $parameter->var->name;
        }

        return 'parameter';
    }

    /**
     * The declared type of a parameter as code; mixed for a parameter without one.
     */
    private static function typeTextOf(Param $parameter): string
    {
        $type = $parameter->type;

        return match (true) {
            $type instanceof UnionType => implode('|', array_map(self::nodeTextOf(...), $type->types)),
            $type instanceof Identifier, $type instanceof Name => $type->toString(),
            default => 'mixed',
        };
    }

    /**
     * One part of a union type as code.
     */
    private static function nodeTextOf(Node $node): string
    {
        if ($node instanceof Identifier || $node instanceof Name) {
            return $node->toString();
        }

        return 'mixed';
    }

    /**
     * The parameters as code, to compare them with what they were.
     *
     * @param  list<Param>  $parameters
     * @return string
     */
    private static function printed(array $parameters): string
    {
        $printer = new Standard();

        return implode(
            ', ',
            array_map(
                $printer->prettyPrint(...),
                array_map(static fn (Param $parameter): array => [$parameter], $parameters),
            ),
        );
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
                        'A Resource is given every column of its model and every relation, an Option of a related Resource or a collection of them; its own attributes but the rules of an id, and a property that is no column, stay, and a relation its model no longer has goes. A constructor written on one line is laid out one parameter a line.',
                        new ResourceShapeWriter(),
                        [
                            'tests/Fixtures/RefactorTools/ResourceShapes/Models/Lamp.php',
                            'tests/Fixtures/RefactorTools/ResourceShapes/Models/Bulb.php',
                            'tests/Fixtures/RefactorTools/ResourceShapes/Resources/LampResource.php',
                            'tests/Fixtures/RefactorTools/ResourceShapes/Resources/BulbResource.php',
                            'tests/Fixtures/RefactorTools/ResourceShapes/Models/Shade.php',
                            'tests/Fixtures/RefactorTools/ResourceShapes/Resources/ShadeResource.php',
                        ],
                    ),
                ];
            }
        };
    }
}
