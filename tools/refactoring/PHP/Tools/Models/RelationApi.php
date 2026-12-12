<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Illuminate\Container\Container;
use Illuminate\Support\Str;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\TraitUse;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\RelationApiWriter;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Writes every model's relation API: a trait per relation with its read methods and, for a child, the parent's
 * create method; the model uses its RelationApi trait, a child is created through its parent's create method, and a
 * generated file no model needs is deleted. Takes no arguments.
 */
final class RelationApi extends RefactorTool
{
    private const string API_FOLDER = '/Concerns/Api/';

    // ----------[ Steps ]----------

    protected function steps(): array
    {
        return [
            $this->writeApi(...),
            $this->createThroughParents(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * Writes each model's traits, has the model use its RelationApi trait, and deletes the generated files no model
     * needs.
     */
    private function writeApi(CodebaseTree $tree): void
    {
        $writer = new RelationApiWriter($tree);
        $expected = [];

        foreach ($tree->files(['extends']) as $file) {
            foreach ($file->nodesOf(Class_::class) as $model) {
                if ($writer->isModel($model) && ! $this->isGenerated($file) && ! $this->isFixture($file)) {
                    $files = $writer->filesOf($model, $file->path);
                    $expected = [
                        ...$expected,
                        ...$files,
                    ];
                    $this->useApiTrait($file, $model, $writer->apiTraitOf($model), $files !== []);
                }
            }
        }

        foreach ($expected as $path => $code) {
            $this->writeFile($tree, $path, $code);
        }

        foreach ($tree->files([RelationApiWriter::GENERATED_MARK]) as $file) {
            if ($this->isGenerated($file) && ! isset($expected[$file->path])) {
                $file->delete();
            }
        }
    }

    /**
     * Has the model use its RelationApi trait when it has one, and drops the use when it has none.
     */
    private function useApiTrait(TreeFile $file, Class_ $model, string $apiTrait, bool $hasApi): void
    {
        $shortName = Str::afterLast($apiTrait, '\\');
        $kept = [];
        $isUsed = false;

        foreach ($model->stmts as $statement) {
            $isApiUse = $statement instanceof TraitUse && $this->namesTrait($statement, $shortName);
            $isUsed = $isUsed || $isApiUse;
            $kept = $isApiUse && ! $hasApi ? $kept : [
                ...$kept,
                $statement,
            ];
        }

        if ($hasApi && ! $isUsed) {
            $file->import($apiTrait);
            $model->stmts = [
                new TraitUse([new Name($shortName)]),
                ...$model->stmts,
            ];
            $file->markChanged();
        }

        if (! $hasApi && $isUsed) {
            $model->stmts = $kept;
            $file->markChanged();
        }
    }

    /**
     * Whether the trait use names the trait.
     */
    private function namesTrait(TraitUse $use, string $shortName): bool
    {
        foreach ($use->traits as $trait) {
            if ($trait->getLast() === $shortName) {
                return true;
            }
        }

        return false;
    }

    /**
     * Writes the generated file when its code changed.
     */
    private function writeFile(CodebaseTree $tree, string $path, string $code): void
    {
        $file = $tree->textFile($path);

        if ($file->code !== $code) {
            $file->rewriteText($code);
        }
    }

    /**
     * Calls the parent's create method in place of each Child::create(parent, ...) outside the generated traits.
     */
    private function createThroughParents(CodebaseTree $tree): void
    {
        $creates = new RelationApiWriter($tree)->createMethodsByChild();

        if ($creates === []) {
            return;
        }

        foreach ($tree->files(['::create(']) as $file) {
            if ($this->isGenerated($file) || $this->isFixture($file)) {
                continue;
            }

            foreach ($file->nodesOf(StaticCall::class) as $call) {
                $this->createThroughParent($file, $call, $creates);
            }
        }
    }

    /**
     * Puts the parent's create method call in the child's create call's place.
     *
     * @param  array<string, array{string, string}>  $creates
     */
    private function createThroughParent(TreeFile $file, StaticCall $call, array $creates): void
    {
        $class = $call->class instanceof Name ? CodebaseTree::resolvedNameOf($call->class) : '';
        $isCreate = $call->name instanceof Identifier && $call->name->name === 'create';
        $arguments = self::argumentsOf($call);

        if (! $isCreate || ! isset($creates[$class]) || $arguments === [] || $call->isFirstClassCallable()) {
            return;
        }

        $rest = array_slice($arguments, 1);
        $parent = $arguments[0]->value;
        $file->replace($call, new MethodCall($parent, $creates[$class][1], $rest));
    }

    /**
     * The call's arguments that are values, leaving out the placeholders of a callable.
     *
     * @return list<Arg>
     */
    private static function argumentsOf(StaticCall $call): array
    {
        $arguments = [];

        foreach ($call->getRawArgs() as $argument) {
            if ($argument instanceof Arg) {
                $arguments[] = $argument;
            }
        }

        return $arguments;
    }

    /**
     * Whether the file is a fixture of the engine's tests, which keeps its code as written.
     */
    private function isFixture(TreeFile $file): bool
    {
        return str_contains($file->path, '/engine-tests/Fixtures/');
    }

    /**
     * Whether the file is one of the generated relation traits.
     */
    private function isGenerated(TreeFile $file): bool
    {
        return str_contains($file->path, self::API_FOLDER) && str_contains($file->code, RelationApiWriter::GENERATED_MARK);
    }

    // ----------[ Tests ]----------

    /**
     * A parent gets a trait per relation with its reads and its child's create, the model uses them, and a child's
     * create elsewhere calls the parent's.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            private const string FOLDER = 'tests/Fixtures/RefactorTools/RelationApi';

            public function test_a_parent_gets_its_relation_traits_and_its_child_create(): void
            {
                $tree = $this->treeAfterRun();
                $trait = $tree->codeOf($this->path('Concerns/Api/ShelfBooksApi.php'));
                $api = $tree->codeOf($this->path('Concerns/Api/ShelfRelationApi.php'));

                $this->assertStringContainsString('public function getBook(string $id): Book', $trait);
                $this->assertStringContainsString('public function countBooks(): int', $trait);
                $this->assertStringContainsString('public function createBook(string $title): Book', $trait);
                $this->assertStringContainsString('return Book::create($this, $title);', $trait);
                $this->assertStringContainsString('use ShelfBooksApi;', $api);
                $this->assertStringContainsString('use ShelfRelationApi;', $tree->codeOf($this->path('Shelf.php')));
            }

            public function test_a_child_created_outside_its_parent_is_created_through_the_parent(): void
            {
                $tree = $this->treeAfterRun();

                $this->assertStringContainsString('$shelf->createBook($title)', $tree->codeOf($this->path('Library.php')));
            }

            private function treeAfterRun(): CodebaseTree
            {
                $names = [
                    'Shelf.php',
                    'Book.php',
                    'Library.php',
                ];
                $paths = array_map($this->path(...), $names);
                $tree = new CodebaseTree($paths);
                new RelationApi()->run($tree, new Committer(false), new Container());

                return $tree;
            }

            private function path(string $name): string
            {
                return base_path(self::FOLDER.'/'.$name);
            }
        };
    }
}
