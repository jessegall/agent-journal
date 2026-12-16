<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Illuminate\Container\Container;
use Override;
use PhpParser\Node;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Tools\CodeGenerator;

/**
 * Writes _ide_helper_scopes.php, an IDE-only file never loaded, listing every model's query scopes as @method lines on
 * Eloquent's builder, so the IDE finds a scope on a relation or a query as it does on the model. Takes no arguments.
 */
final class ScopeStubWriter extends CodeGenerator
{

    // ----------[ Steps ]----------

    /**
     * The file the stubs are written to, from the project's root.
     */
    public const string STUB_FILE = '_ide_helper_scopes.php';

    /**
     * The model.
     */
    private const string MODEL = 'Illuminate\Database\Eloquent\Model';

    /**
     * The scope.
     */
    private const string SCOPE = 'Illuminate\Database\Eloquent\Attributes\Scope';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'scope-stubs';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeGenerated(...),
        ];
    }

    /**
     * Gives the stubs file with the scopes of every model.
     */
    #[Override]
    protected function generate(CodebaseTree $tree): array
    {
        $scopes = [];

        foreach ($tree->files(['extends']) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                if ($class->isAbstract() || ! self::isModel($tree, $class)) {
                    continue;
                }

                foreach ($class->getMethods() as $method) {
                    if (self::isScope($method)) {
                        $scopes[$method->name->toString()] ??= self::methodLine($method);
                    }
                }
            }
        }

        ksort($scopes);

        $path = $tree->root().'/'.self::STUB_FILE;

        return [
            $path => self::fileOf($scopes),
        ];
    }

    /**
     * Whether the class extends Eloquent's model, directly or through the classes of the tree.
     */
    private static function isModel(CodebaseTree $tree, Class_ $class): bool
    {
        $current = $class;

        while ($current instanceof Class_ && $current->extends !== null) {
            $parent = CodebaseTree::resolvedNameOf($current->extends);

            if ($parent === self::MODEL) {
                return true;
            }

            $current = $tree->classDeclaration($parent);
        }

        return false;
    }

    /**
     * Whether the method carries Eloquent's #[Scope].
     */
    private static function isScope(ClassMethod $method): bool
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (CodebaseTree::resolvedNameOf($attribute->name) === self::SCOPE) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The scope as a @method line, its parameters after the query.
     */
    private static function methodLine(ClassMethod $method): string
    {
        $parameters = array_slice($method->params, 1);
        $written = implode(', ', array_map(self::parameterOf(...), $parameters));

        return "@method \$this {$method->name->toString()}({$written})";
    }

    /**
     * The parameter as a doc block writes it.
     */
    private static function parameterOf(Param $parameter): string
    {
        $type = self::typeNameOf($parameter->type);
        $variadic = $parameter->variadic ? '...' : '';
        $name = $parameter->var instanceof Node\Expr\Variable && is_string($parameter->var->name) ? $parameter->var->name : '';

        return trim("{$type} {$variadic}\${$name}");
    }

    /**
     * The type as a doc block writes it from any namespace: a class fully qualified, a union as mixed, none as nothing.
     */
    private static function typeNameOf(Node|null $type = null): string
    {
        return match (true) {
            $type === null => '',
            $type instanceof NullableType => self::typeNameOf($type->type),
            $type instanceof Identifier => $type->toString(),
            $type instanceof Name => '\\'.CodebaseTree::resolvedNameOf($type),
            default => 'mixed',
        };
    }

    /**
     * The text of the stubs file.
     *
     * @param  array<string, string>  $scopes
     * @return string
     */
    private static function fileOf(array $scopes): string
    {
        $lines = implode("\n", array_map(static fn (string $line): string => "     * {$line}", $scopes));
        $attribute = '\\'.CodeGenerator::ATTRIBUTE;
        $key = self::key();

        return "<?php\n\n// Written by php tools/refactor scope-stubs for the IDE only; never loaded.\n\n"
            ."namespace Illuminate\\Database\\Eloquent {\n    /**\n{$lines}\n     */\n"
            ."    #[{$attribute}('{$key}')]\n    class Builder {}\n}\n";
    }

    // ----------[ Tests ]----------

    /**
     * The stubs list a fixture model's scope with its parameters after the query.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * The line the fixture model's scope gives.
             */
            private const string SCOPE_LINE = '@method $this onShelf(string $shelf, int ...$copies)';

            public function test_the_stubs_list_each_scope_with_its_parameters_after_the_query(): void
            {
                $path = base_path('tests/Fixtures/RefactorTools/ScopeStubs/Book.php');
                $tree = new CodebaseTree([$path]);

                new ScopeStubWriter()->run($tree, new Committer(false), new Container());

                $stubs = $tree->codeOf($tree->root().'/'.ScopeStubWriter::STUB_FILE);

                $this->assertStringContainsString(self::SCOPE_LINE, $stubs);
                $this->assertStringContainsString(ScopeStubWriter::key(), $stubs);
            }
        };
    }
}
