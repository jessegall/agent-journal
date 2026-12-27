<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Tests;

use Override;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\TraitUse;
use PhpParser\NodeFinder;
use PhpParser\PrettyPrinter\Standard;
use RuntimeException;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\NodeCopier;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Lets each test class of the folders use a trait in place of its own copies of the trait's methods. A copy has the
 * same name and does the same; a private constant only the copy used goes with it:
 *
 *   php tools/refactor shared-test-helpers Domain\\Plans\\Tests\\Support\\SeedsPlans domain/Plans/tests [--apply]
 */
final class SharedTestHelperWriter extends RefactorTool implements ArgumentReceiver
{
    // ----------[ Steps ]----------

    /**
     * @param  string  $trait
     * @param  list<string>  $folders
     */
    public function __construct(private readonly string $trait, private readonly array $folders) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        if (count($arguments) < 2) {
            throw new RuntimeException('Give the trait and the folders of the tests that may use it.');
        }

        return new self(ltrim($arguments[0], '\\'), array_slice($arguments, 1));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->shareHelpers(...), UnusedImportDropper::class];
    }

    /**
     * Gives the trait to each class with a copy of one of its methods.
     *
     * @throws RuntimeException when the trait is no part of the codebase
     */
    private function shareHelpers(CodebaseTree $tree): void
    {
        $trait = $tree->classDeclaration($this->trait) ?? throw new RuntimeException("{$this->trait} is not found.");
        $forms = self::formsOf($trait);

        foreach ($tree->files(array_keys($forms), within: $this->isInFolders(...)) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                $copies = array_intersect_assoc(self::formsOf($class), $forms);

                if ($copies !== []) {
                    $this->replaceCopies($tree, $file, $class, array_keys($copies));
                }
            }
        }
    }

    /**
     * Whether the file stands in one of the folders.
     */
    private function isInFolders(string $path): bool
    {
        return array_any($this->folders, static fn (string $folder): bool => str_contains($path, trim($folder, '/').'/'));
    }

    /**
     * Takes the copies out of the class and gives it the trait. A class that already gets a method of one of the names
     * from another trait is named for a repair by hand.
     *
     * @param  CodebaseTree  $tree
     * @param  TreeFile  $file
     * @param  Class_  $class
     * @param  list<string>  $names
     */
    private function replaceCopies(CodebaseTree $tree, TreeFile $file, Class_ $class, array $names): void
    {
        $used = self::traitsOf($class);

        foreach (array_diff($used, [$this->trait]) as $other) {
            if (array_any($names, static fn (string $name): bool => $tree->methodOf($other, $name) !== null)) {
                fwrite(STDERR, "by hand: {$file->path} gets a method of the same name from {$other}\n");

                return;
            }
        }

        $constants = self::constantsReadIn(array_map($class->getMethod(...), $names));

        $class->stmts = array_values(array_filter(
            $class->stmts,
            static fn ($statement): bool => ! $statement instanceof ClassMethod
                || ! in_array($statement->name->toString(), $names, strict: true),
        ));

        self::removeUnreadConstants($class, $constants);

        if (! in_array($this->trait, $used, strict: true)) {
            array_unshift($class->stmts, new TraitUse([new Name(ClassNameText::shortName($this->trait))]));

            $file->import($this->trait);
        }

        $file->markChanged();
    }

    /**
     * The code of each private method by its name, with the constants of the class written out and without its comment.
     *
     * @param  ClassLike  $class
     * @return array<string, string>
     */
    private static function formsOf(ClassLike $class): array
    {
        $printer = new Standard();
        $values = [];
        $forms = [];

        foreach ($class->getConstants() as $statement) {
            foreach ($statement->consts as $constant) {
                $values["self::{$constant->name->toString()}"] = $printer->prettyPrintExpr($constant->value);
            }
        }

        foreach ($class->getMethods() as $method) {
            if (! $method->isPrivate()) {
                continue;
            }

            $copy = NodeCopier::copyOf($method);
            $copy->setAttribute('comments', []);

            $forms[$method->name->toString()] = strtr($printer->prettyPrint([$copy]), $values);
        }

        return $forms;
    }

    /**
     * The full names of the traits the class uses.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function traitsOf(Class_ $class): array
    {
        $names = [];

        foreach ($class->getTraitUses() as $use) {
            array_push($names, ...array_map(CodebaseTree::resolvedNameOf(...), $use->traits));
        }

        return $names;
    }

    /**
     * The names of the constants of the class itself that the nodes read.
     *
     * @param  array<array-key, mixed>  $nodes
     * @return list<string>
     */
    private static function constantsReadIn(array $nodes): array
    {
        $names = [];

        foreach (new NodeFinder()->findInstanceOf($nodes, ClassConstFetch::class) as $read) {
            if ($read->class instanceof Name && $read->class->toString() === 'self' && $read->name instanceof Identifier) {
                $names[] = $read->name->toString();
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * Removes each private constant of the names that the class no longer reads.
     *
     * @param  Class_  $class
     * @param  list<string>  $names
     */
    private static function removeUnreadConstants(Class_ $class, array $names): void
    {
        $unread = array_diff($names, self::constantsReadIn($class->stmts));

        $class->stmts = array_values(array_filter(
            $class->stmts,
            static fn ($statement): bool => ! $statement instanceof ClassConst
                || ! $statement->isPrivate()
                || count($statement->consts) !== 1
                || ! in_array($statement->consts[0]->name->toString(), $unread, strict: true),
        ));
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a test with copies of both methods, one whose method of the name does something else, and one that has
     * the trait already.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * The folder of the fixtures.
             */
            private const string FIXTURES = 'tests/Fixtures/RefactorTools/SharedTestHelpers';

            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                $tool = SharedTestHelperWriter::fromArguments([
                    'Tests\\Fixtures\\RefactorTools\\SharedTestHelpers\\Support\\SeedsLamps',
                    self::FIXTURES,
                ]);

                return [
                    new ToolFixtureCase(
                        'a test uses the trait in place of its copies, and one that does something else keeps its own',
                        $tool,
                        [
                            self::FIXTURES.'/Support/SeedsLamps.php',
                            self::FIXTURES.'/LampBroken.php',
                            self::FIXTURES.'/LampSold.php',
                            self::FIXTURES.'/LampTurnedOn.php',
                        ],
                    ),
                ];
            }
        };
    }
}
