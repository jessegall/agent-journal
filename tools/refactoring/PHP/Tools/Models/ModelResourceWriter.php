<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use App\Engine\Options\Option;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\RelationApiWriter;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Makes a model answer its resource with XResource::from($this) where asResource() hands the resource the model's own
 * columns in its order, and puts that resource on laravel-data's Resource with snake case input names; a model whose
 * resource takes anything else is left for a user. Run as php tools/refactor resources-from-models [--apply].
 */
final class ModelResourceWriter extends RefactorTool
{
    /**
     * The model bases.
     */
    private const array MODEL_BASES = [
        'RootModel',
        'ChildModel',
        'Model',
    ];

    /**
     * The resource imports.
     */
    private const array RESOURCE_IMPORTS = [
        'Spatie\LaravelData\Attributes\MapInputName',
        'Spatie\LaravelData\Mappers\SnakeCaseMapper',
        'Spatie\LaravelData\Resource',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeFromModels(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function writeFromModels(CodebaseTree $tree): void
    {
        $resources = [];

        foreach ($tree->files('Model') as $file) {
            foreach (new NodeFinder()->findInstanceOf($file->statements, Class_::class) as $class) {
                $resources = [
                    ...$resources,
                    ...$this->writeFromModel($tree, $file, $class),
                ];
            }
        }

        foreach (array_unique($resources) as $resource) {
            $this->moveOntoResource($tree, $resource);
        }
    }

    /**
     * Rewrites the model's asResource() when its resource takes the model's own columns; the resource's class, if so.
     *
     * @param  CodebaseTree  $tree
     * @param  TreeFile  $file
     * @param  Class_  $class
     * @return list<string>
     */
    private function writeFromModel(CodebaseTree $tree, TreeFile $file, Class_ $class): array
    {
        $method = $class->getMethod('asResource');
        $return = $this->onlyReturnOf($class, $method);
        $new = $return?->expr;

        if ($return === null || ! $new instanceof New_ || ! $new->class instanceof Name) {
            return [];
        }

        $shortName = $new->class->toString();
        $resource = $file->imports()[strtolower($shortName)] ?? $this->inNamespaceOf($file, $shortName);
        $parameters = $this->parametersOf($tree, $resource);

        if ($parameters === [] || ! $this->passesModelColumns($new, $parameters) || $file->committedCode() !== $file->code) {
            return [];
        }

        $code = $file->committedCode();
        $start = $return->getStartFilePos();
        $end = $return->getEndFilePos() + 1;

        $file->rewriteText(substr($code, 0, $start)."return {$shortName}::from(\$this);".substr($code, $end));

        return [
            $resource,
        ];
    }

    /**
     * The class a short name names in the file's own namespace.
     */
    private function inNamespaceOf(TreeFile $file, string $shortName): string
    {
        $namespace = $file->namespaceNode()?->name;

        if ($namespace === null) {
            return $shortName;
        }

        return "{$namespace->toString()}\\{$shortName}";
    }

    /**
     * The return that is the model's method's only statement; none for another class or another body.
     *
     * @param  Class_  $class
     * @param  ClassMethod|null  $method
     * @return Return_|null
     */
    private function onlyReturnOf(Class_ $class, ClassMethod|null $method = null): Return_|null
    {
        $isModel = $class->extends !== null && in_array($class->extends->getLast(), self::MODEL_BASES, true);
        $statements = array_values($method->stmts ?? []);
        $return = count($statements) === 1 ? $statements[0] : null;

        if (! $isModel || ! $return instanceof Return_) {
            return null;
        }

        return $return;
    }

    /**
     * The names of the resource's constructor parameters, in order; none for a class outside the tree.
     *
     * @param  CodebaseTree  $tree
     * @param  string  $resource
     * @return list<string>
     */
    private function parametersOf(CodebaseTree $tree, string $resource): array
    {
        if (Option::fromText($resource)->isEmpty()) {
            return [];
        }

        $constructor = $tree->methodOf($resource, '__construct');

        if ($constructor === null) {
            return [];
        }

        $names = array_map(RelationApiWriter::parameterName(...), $constructor->params);

        return array_values($names);
    }

    /**
     * Whether each argument is the model's own column whose camel case name is the parameter's at its place.
     *
     * @param  New_  $new
     * @param  list<string>  $parameters
     * @return bool
     */
    private function passesModelColumns(New_ $new, array $parameters): bool
    {
        if (count($new->args) !== count($parameters)) {
            return false;
        }

        foreach (array_values($new->getArgs()) as $index => $argument) {
            $value = $argument->value;

            $isModelColumn = $value instanceof PropertyFetch
                && $value->var instanceof Variable
                && $value->var->name === 'this'
                && $value->name instanceof Identifier;

            if (! $isModelColumn || self::camelOf($value->name->toString()) !== $parameters[$index]) {
                return false;
            }
        }

        return true;
    }

    /**
     * Puts the resource on laravel-data's Resource, reading its input names in snake case.
     */
    private function moveOntoResource(CodebaseTree $tree, string $resource): void
    {
        $file = $tree->declaringFileOf($resource);
        $declaration = $tree->classDeclaration($resource);

        if ($file === null || ! $declaration instanceof Class_ || $declaration->extends?->getLast() !== 'Data') {
            return;
        }

        if ($file->committedCode() !== $file->code) {
            return;
        }

        $code = $file->committedCode();
        $classStart = $declaration->getStartFilePos();
        $lineStart = strrpos(substr($code, 0, $classStart), "\n") + 1;
        $mapped = substr($code, 0, $lineStart)."#[MapInputName(SnakeCaseMapper::class)]\n".substr($code, $lineStart);
        $onResource = (string) preg_replace('/\bextends Data\b/', 'extends Resource', $mapped, 1);

        $file->rewriteText($this->withImports($onResource));
    }

    /**
     * The code with the resource's imports, and without the Data import once nothing else names Data.
     */
    private function withImports(string $code): string
    {
        $imports = array_map(static fn (string $class): string => "use {$class};", self::RESOURCE_IMPORTS);
        $missing = array_filter($imports, static fn (string $import): bool => ! str_contains($code, $import));
        $imported = (string) preg_replace('/^(use [^;]+;\n)(?!use )/m', '$1'.implode("\n", $missing)."\n", $code, 1);
        $withoutDataImport = Str::remove("use Spatie\\LaravelData\\Data;\n", $imported);
        $namesData = preg_match('/\bData\b/', $withoutDataImport) === 1;

        if ($namesData) {
            return $imported;
        }

        return $withoutDataImport;
    }

    /**
     * @param  string  $column
     * @return string
     */
    private static function camelOf(string $column): string
    {
        return lcfirst(Str::remove('_', ucwords($column, '_')));
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a model handing its resource its own columns, and one handing it something else.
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
                        'a model of its own columns answers from itself, its resource moves onto Resource',
                        new ModelResourceWriter(),
                        [
                            'tests/Fixtures/RefactorTools/ResourcesFromModels/Shelf.php',
                            'tests/Fixtures/RefactorTools/ResourcesFromModels/ShelfResource.php',
                        ],
                    ),
                ];
            }
        };
    }
}
