<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use App\Engine\Domains\Contracts\DomainApi;
use Illuminate\Container\Container;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\TraitUse;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\RelationApiWriter;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Tools\CodeGenerator;

/**
 * Writes every model's relation API: a trait per relation with its read methods and, for a child, the parent's
 * protected create method; the model uses its RelationApi trait, a child the parent creates with its static create goes
 * through that method, and a generated file no model needs is deleted. Takes no arguments.
 */
final class RelationApi extends CodeGenerator implements DomainApi
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'model-api';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->writeGenerated(...), $this->createThroughParents(...), UnusedImportDropper::class];
    }

    /**
     * Has each model use its RelationApi trait and gives the traits of every model.
     */
    #[Override]
    protected function generate(CodebaseTree $tree): array
    {
        $writer = new RelationApiWriter($tree);
        $expected = [];

        foreach ($tree->files(RelationApiWriter::modelWords()) as $file) {
            foreach ($file->nodesOf(Class_::class) as $model) {
                if ($writer->isModel($model) && ! self::isGenerated($file) && ! $this->isFixture($file)) {
                    $files = $writer->filesOf($model, $file->path);

                    $expected = [...$expected, ...$files];

                    foreach ($writer->apiTraitOf($model) as $apiTrait) {
                        $this->useApiTrait($file, $model, $apiTrait, $files !== []);
                    }
                }
            }
        }

        return $expected;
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

            $kept = $isApiUse && ! $hasApi ? $kept : [...$kept, $statement];
        }

        if ($hasApi && ! $isUsed) {
            $file->import($apiTrait);

            $model->stmts = [new TraitUse([new Name($shortName)]), ...$model->stmts];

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
     * Calls the parent's create method in place of each Child::create(parent, ...) outside the generated traits.
     */
    private function createThroughParents(CodebaseTree $tree): void
    {
        $creates = new RelationApiWriter($tree)->createMethodsByChild();

        if ($creates === []) {
            return;
        }

        foreach ($tree->files(['::create(']) as $file) {
            if (self::isGenerated($file) || $this->isFixture($file)) {
                continue;
            }

            foreach ($file->nodesOf(StaticCall::class) as $call) {
                $this->createThroughParent($file, $call, $creates);
            }
        }
    }

    /**
     * Puts the parent's create method call in the child's create call's place, when the parent itself makes the child.
     *
     * @param  TreeFile  $file
     * @param  StaticCall  $call
     * @param  array<string, array{string, string}>  $creates
     */
    private function createThroughParent(TreeFile $file, StaticCall $call, array $creates): void
    {
        if (! $call->class instanceof Name) {
            return;
        }

        $class = CodebaseTree::resolvedNameOf($call->class);
        $isCreate = $call->name instanceof Identifier && $call->name->name === 'create';
        $arguments = self::argumentsOf($call);

        if (! $isCreate || ! isset($creates[$class]) || $arguments === [] || $call->isPartialFunctionApplication()) {
            return;
        }

        $parent = $arguments[0]->value;
        $isMadeByParent = $parent instanceof Variable && $parent->name === 'this';

        if ($isMadeByParent) {
            $rest = array_slice($arguments, 1);

            $file->replace($call, new MethodCall($parent, $creates[$class][1], $rest));
        }
    }

    /**
     * The call's arguments that are values, leaving out the placeholders of a callable.
     *
     * @param  StaticCall  $call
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
        return str_contains($file->path, '/tests/Engine/Fixtures/');
    }

    // ----------[ Tests ]----------

    /**
     * A parent gets a trait per relation with its reads and its child's create, the model uses them, and a child's
     * create elsewhere calls the parent's.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            private const string FOLDER = 'tests/Fixtures/RefactorTools/RelationApi';

            public function test_a_parent_gets_its_relation_traits_and_its_child_create(): void
            {
                $tree = $this->treeAfterRun();
                $trait = $tree->codeOf($this->path('Concerns/Api/ShelfBooksApi.php'))->get();
                $api = $tree->codeOf($this->path('Concerns/Api/ShelfRelationApi.php'))->get();

                $this->assertStringContainsString('public function getBook(string $id): Book', $trait);
                $this->assertStringContainsString('public function countBooks(): int', $trait);
                $this->assertStringContainsString('protected function createBook(string $title): Book', $trait);
                $this->assertStringContainsString('return Book::create($this, $title);', $trait);
                $this->assertStringContainsString('use ShelfBooksApi;', $api);
                $this->assertStringContainsString('use ShelfRelationApi;', $tree->codeOf($this->path('Shelf.php'))->get());
            }

            public function test_a_membership_check_documents_its_id(): void
            {
                $trait = $this->treeAfterRun()->codeOf($this->path('Concerns/Api/ShelfBooksApi.php'))->get();
                $doc = <<<'PHP'
     * @param  string  $id
     * @return bool
     */
    public function hasBook(string $id): bool
PHP;

                $this->assertStringContainsString($doc, $trait);
            }

            public function test_a_record_the_model_holds_the_id_of_gets_its_reads_and_its_setters(): void
            {
                $tree = $this->treeAfterRun();
                $collection = $tree->codeOf($this->path('Concerns/Api/BookShelfApi.php'))->get();
                $lentFrom = $tree->codeOf($this->path('Concerns/Api/BookLentFromApi.php'))->get();

                $this->assertStringContainsString('public function getShelf(): Shelf', $collection);
                $this->assertStringContainsString('protected function setShelf(Shelf $shelf): void', $collection);
                $this->assertStringContainsString('$this->shelf()->associate($shelf);', $collection);
                $this->assertStringContainsString('public function assignShelf(Shelf $shelf): void', $collection);
                $this->assertStringContainsString('$this->save();', $collection);
                $this->assertStringContainsString('protected function setLentFrom(Library|Option $library): void', $lentFrom);
                $this->assertStringContainsString('$this->lentFrom()->associate(Option::ensure($library)->getOrElse(null));', $lentFrom);
                $this->assertStringContainsString('public function assignLentFrom(Library|Option $library): void', $lentFrom);
            }

            public function test_a_link_through_a_relation_class_of_its_own_gets_the_same_reads_and_setters(): void
            {
                $trait = $this->treeAfterRun()->codeOf($this->path('Concerns/Api/BookLenderApi.php'))->get();

                $this->assertStringContainsString('public function findLender(): Option', $trait);
                $this->assertStringContainsString('protected function setLender(Library|Option $library): void', $trait);
                $this->assertStringContainsString('$this->lender()->associate(', $trait);
                $this->assertStringContainsString('public function assignLender(Library|Option $library): void', $trait);
            }

            public function test_a_relation_that_gives_a_part_of_the_children_creates_none(): void
            {
                $trait = $this->treeAfterRun()->codeOf($this->path('Concerns/Api/ShelfNewestBookApi.php'))->get();

                $this->assertStringContainsString('public function findNewestBook(): Option', $trait);
                $this->assertStringNotContainsString('create', $trait);
            }

            public function test_a_child_its_parent_creates_goes_through_the_parent_s_method_and_one_created_elsewhere_stays(): void
            {
                $tree = $this->treeAfterRun();

                $this->assertStringContainsString('$this->createBook($title)', $tree->codeOf($this->path('Shelf.php'))->get());
                $this->assertStringContainsString('Book::create($shelf, $title)', $tree->codeOf($this->path('Library.php'))->get());
            }

            public function test_a_trait_whose_relation_is_gone_is_deleted_by_its_generated_attribute(): void
            {
                $deleted = [];

                foreach ($this->treeAfterRun()->touchedFiles() as $file) {
                    if ($file->isDeleted()) {
                        $deleted[] = basename($file->path);
                    }
                }

                $this->assertSame(['ShelfMagazinesApi.php'], $deleted);
            }

            public function test_a_create_imports_the_classes_only_its_doc_comment_names(): void
            {
                $trait = $this->treeAfterRun()->codeOf($this->path('Concerns/Api/ShelfLabelsApi.php'))->get();

                $this->assertStringContainsString('use Tests\Fixtures\RefactorTools\RelationApi\Paint\Color;', $trait);
                $this->assertStringContainsString('@param  list<Color>  $colors', $trait);
            }

            public function test_a_relation_that_takes_values_gives_its_reads_the_same_values(): void
            {
                $trait = $this->treeAfterRun()->codeOf($this->path('Concerns/Api/ShelfLabelsInApi.php'))->get();

                $this->assertStringContainsString('public function getLabelsIn(array $colors, int $limit): Collection', $trait);
                $this->assertStringContainsString('return $this->labelsIn($colors, $limit)->get();', $trait);
                $this->assertStringContainsString('public function countLabelsIn(array $colors, int $limit): int', $trait);
                $this->assertStringContainsString('@param  list<Color>  $colors', $trait);
            }

            private function treeAfterRun(): CodebaseTree
            {
                $names = ['Shelf.php', 'Book.php', 'Label.php', 'Library.php'];

                $paths = array_map($this->path(...), $names);
                $leftBehind = $this->path('Concerns/Api/ShelfMagazinesApi.php');
                $byHand = $this->path('Concerns/Api/CountsBooks.php');
                $tree = new CodebaseTree($paths, generatedPaths: [$leftBehind, $byHand]);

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
