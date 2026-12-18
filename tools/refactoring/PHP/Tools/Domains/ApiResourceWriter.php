<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\Option;
use Illuminate\Support\Str;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\UseItem;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Domains\ApiModelReturnValidator;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\DocumentationComment;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\ResourceTypeMap;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TreeValueTypeReader;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Fixes what ApiModelReturnValidator finds: each public method of a domain API that gives back a model gives back its
 * resource, alone, in an Option or in a list, and each read of a column on a value the tree then types as a resource
 * reads the resource's camel case property, so $agent->actor_id becomes $agent->actorId. A call of a model's method on a
 * resource is left for a person. Takes no arguments.
 */
final class ApiResourceWriter extends RefactorTool
{
    /**
     * The native return types that hold several values, whose items are mapped to their resources.
     */
    private const array HOLDERS = [
        Option::class,
        self::LIST,
        self::MODEL_LIST,
    ];

    /**
     * The list a method gives back resources in.
     */
    private const string LIST = 'Illuminate\Support\Collection';

    /**
     * The list of models, which holds no resources, so a method that gives back resources gives back a LIST.
     */
    private const string MODEL_LIST = 'Illuminate\Database\Eloquent\Collection';

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeApiReturns(...),
            $this->writeResourceReads(...),
        ];
    }

    /**
     * Makes each API method that gives back a model give back its resource.
     */
    private function writeApiReturns(CodebaseTree $tree): void
    {
        $resources = ResourceTypeMap::of($tree);
        $types = new TypeFamilyIndex($tree);

        foreach ($tree->nodesOf(Class_::class, ['DomainApi']) as [$file, $api]) {
            $name = $api->namespacedName?->toString();

            if ($name === null || ! $types->isBelow($name, DomainApi::class)) {
                continue;
            }

            $returned = [];

            foreach ($api->getMethods() as $method) {
                $model = self::returnedModelOf($method, $file, $resources);

                if ($model !== null) {
                    $returned[$method->name->toString()] = $model;
                }
            }

            foreach ($returned as $methodName => $model) {
                $method = $api->getMethod($methodName);

                if ($method instanceof ClassMethod) {
                    self::writeMethod($file, $method, $model, $resources, array_keys($returned));
                }
            }

            self::writeListImport($file);
        }
    }

    /**
     * Imports the plain list in place of the list of models once nothing in the file names the list of models.
     */
    private static function writeListImport(TreeFile $file): void
    {
        $imports = $file->findInstances(UseItem::class, self::importsModelList(...));
        $names = $file->findInstances(Name::class, self::namesModelList(...));

        if (count($imports) === 1 && count($names) === 1) {
            $imports[0]->name = new Name(self::LIST);
        }
    }

    /**
     * Whether the import is of the list of models.
     */
    private static function importsModelList(UseItem $item): bool
    {
        return $item->name->toString() === self::MODEL_LIST;
    }

    /**
     * Whether the name is the list of models, its import included.
     */
    private static function namesModelList(Name $name): bool
    {
        return CodebaseTree::resolvedNameOf($name) === self::MODEL_LIST;
    }

    /**
     * Makes each read of a column on a resource read the resource's property of the same name in camel case.
     */
    private function writeResourceReads(CodebaseTree $tree): void
    {
        $resources = ResourceTypeMap::of($tree);
        $values = new TreeValueTypeReader($tree, new TypeFamilyIndex($tree));
        $properties = [];

        foreach ($tree->nodesOf(PropertyFetch::class) as [$file, $fetch]) {
            $column = $fetch->name instanceof Identifier ? $fetch->name->toString() : null;

            if ($column === null || ! str_contains($column, '_')) {
                continue;
            }

            $type = $values->typeOf($fetch->var);

            if ($type === null || $resources->modelOf($type) === null) {
                continue;
            }

            $properties[$type] ??= self::propertiesOf($tree, $type);
            $property = Str::camel($column);

            if (in_array($property, $properties[$type], true)) {
                $fetch->name = new Identifier($property);
                $file->markChanged();
            }
        }
    }

    /**
     * The model the method gives back, alone, in an Option or in a list; null for a method that gives back none or is
     * not public.
     */
    private static function returnedModelOf(ClassMethod $method, TreeFile $file, ResourceTypeMap $resources): string|null
    {
        $native = $method->returnType instanceof Name ? CodebaseTree::resolvedNameOf($method->returnType) : null;

        if (! $method->isPublic() || $native === ApiModelReturnValidator::PAGINATOR) {
            return null;
        }

        $comment = $method->getDocComment()?->getText();
        $documented = $comment === null ? null : DocumentationComment::returnTypeOf($comment);
        $documentedNames = self::fullNamesIn($documented, $file);
        $nativeNames = $native === null ? [] : [$native];

        foreach ([...$nativeNames, ...$documentedNames] as $name) {
            if (isset($resources->resources[$name])) {
                return $name;
            }
        }

        return null;
    }

    /**
     * The class names of the doc type, in full as the file names them.
     *
     * @return list<string>
     */
    private static function fullNamesIn(TypeNode|null $type, TreeFile $file): array
    {
        if ($type === null) {
            return [];
        }

        return array_map($file->fullNameOf(...), ResourceTypeMap::classNamesIn($type));
    }

    /**
     * Makes the method give back the model's resource: its @return line, its return type and each value it returns.
     *
     * @param  TreeFile  $file
     * @param  ClassMethod  $method
     * @param  string  $model
     * @param  ResourceTypeMap  $resources
     * @param  list<string>  $converted  the names of the API's methods that are made to give back resources
     */
    private static function writeMethod(
        TreeFile $file,
        ClassMethod $method,
        string $model,
        ResourceTypeMap $resources,
        array $converted,
    ): void {
        $resource = $resources->resources[$model];
        $native = $method->returnType instanceof Name ? CodebaseTree::resolvedNameOf($method->returnType) : null;

        self::writeReturnLine($file, $method, $resources);

        if ($native === $model) {
            $method->returnType = self::nameOf($resource);
        }

        if ($native === self::MODEL_LIST) {
            $method->returnType = self::nameOf(self::LIST);
        }

        foreach (TreeFile::findInstancesIn($method->stmts ?? [], Return_::class, self::returnsOwnValue(...)) as $return) {
            if ($return->expr instanceof Expr && ! self::readsConverted($return->expr, $converted)) {
                $return->expr = self::asResourceOf($return->expr, $native, $model, $resource);
            }
        }

        self::importOf($file, $resource);
        $file->markChanged();
    }

    /**
     * Names the model's resource in place of the model on the method's @return line, when it has one.
     */
    private static function writeReturnLine(TreeFile $file, ClassMethod $method, ResourceTypeMap $resources): void
    {
        $comment = Option::fromValue($method->getDocComment()?->getText());
        $documented = $comment->map(DocumentationComment::returnTypeOf(...))->getOrElse(null);

        if ($documented === null) {
            return;
        }

        $full = ResourceTypeMap::mappedNames($documented, $file->fullNameOf(...));
        $short = ResourceTypeMap::mappedNames($resources->withResources($full), ClassNameText::shortName(...));
        $written = DocumentationComment::withTag($comment, '@return', (string) $short);

        $method->setDocComment(new Doc($written));
    }

    /**
     * Whether the return gives a value of its own method, not of a closure inside it.
     */
    private static function returnsOwnValue(Return_ $return): bool
    {
        $function = $return->getAttribute('parent');

        while ($function instanceof Node && ! $function instanceof FunctionLike) {
            $function = $function->getAttribute('parent');
        }

        return $function instanceof ClassMethod && $return->expr !== null;
    }

    /**
     * Whether the value starts from a call of another method of the API that is made to give back resources.
     *
     * @param  list<string>  $converted
     */
    private static function readsConverted(Expr $value, array $converted): bool
    {
        $root = $value;

        while ($root instanceof MethodCall && ! self::isOwnCall($root)) {
            $root = $root->var;
        }

        $isOwnCall = $root instanceof MethodCall && $root->name instanceof Identifier;

        return $isOwnCall && in_array($root->name->toString(), $converted, true);
    }

    /**
     * Whether the call is one of the class's own methods, on $this.
     */
    private static function isOwnCall(MethodCall $call): bool
    {
        return $call->var instanceof Variable && $call->var->name === 'this';
    }

    /**
     * The value given back as the resource: the model's asResource(), or each item of an Option or a list mapped to it.
     */
    private static function asResourceOf(Expr $value, string|null $native, string $model, string $resource): Expr
    {
        if ($native === $model) {
            return new MethodCall($value, 'asResource');
        }

        if (! in_array($native, self::HOLDERS, true)) {
            return $value;
        }

        $modelName = ClassNameText::shortName($model);
        $variable = new Variable(lcfirst($modelName));
        $item = new Param($variable, type: self::nameOf($model));
        $mapper = new ArrowFunction([
            'static' => true,
            'params' => [
                $item,
            ],
            'returnType' => self::nameOf($resource),
            'expr' => new MethodCall($variable, 'asResource'),
        ]);

        return new MethodCall($value, 'map', [new Arg($mapper)]);
    }

    /**
     * The class's short name, which the tree resolves to the class in full.
     */
    private static function nameOf(string $class): Name
    {
        return new Name(ClassNameText::shortName($class), ['resolvedName' => new FullyQualified($class)]);
    }

    /**
     * Imports the class into the file unless it stands in the file's namespace.
     */
    private static function importOf(TreeFile $file, string $class): void
    {
        if (! $file->sharesNamespaceWith($class)) {
            $file->import($class);
        }
    }

    /**
     * The names of the properties the resource's constructor declares.
     *
     * @return list<string>
     */
    private static function propertiesOf(CodebaseTree $tree, string $resource): array
    {
        $class = $tree->classDeclaration($resource);
        $constructor = $class instanceof Class_ ? $class->getMethod('__construct') : null;
        $names = [];

        foreach ($constructor->params ?? [] as $param) {
            if ($param->var instanceof Variable && is_string($param->var->name)) {
                $names[] = $param->var->name;
            }
        }

        return $names;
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
                        'an API method gives back the resource of its model, alone, in an Option or in a list, and a caller reads its camel case property',
                        new ApiResourceWriter(),
                        [
                            'tests/Fixtures/RefactorTools/ApiResources/LampsApi.php',
                            'tests/Fixtures/RefactorTools/ApiResources/LampReader.php',
                        ],
                    ),
                ];
            }
        };
    }
}
