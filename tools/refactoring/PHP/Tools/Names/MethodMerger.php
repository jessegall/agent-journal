<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Names;

use Override;
use PhpParser\Node\Stmt\ClassMethod;
use RuntimeException;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\RenameMembersStep;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Merges a method into another one of its class that does the same job: every call of the first calls the second, and
 * the first goes. Run it with php tools/refactor merge-method <class> <method> <method that stays> [--apply].
 */
final class MethodMerger extends RefactorTool implements ArgumentReceiver
{
    /**
     * Where the method that goes stands among the statements of its class, once found.
     */
    private int $position = 0;

    // ----------[ Steps ]----------

    /**
     * @param  string  $class
     * @param  string  $merged
     * @param  string  $kept
     */
    public function __construct(
        private readonly string $class,
        private readonly string $merged,
        private readonly string $kept,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        if (count($arguments) !== 3) {
            throw new RuntimeException('Give the class, the method that goes and the method that stays.');
        }

        [$class, $merged, $kept] = $arguments;

        return new self($class, $merged, $kept);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        $rename = [
            'method',
            $this->class,
            $this->merged,
            $this->kept,
        ];

        return [
            $this->findMerged(...),
            new RenameMembersStep([$rename], [], dirname(__DIR__, 5), mergesMembers: true),
            $this->removeMerged(...),
        ];
    }

    /**
     * Finds where the method that goes stands; refused when the class does not declare both methods.
     *
     * @param  CodebaseTree  $tree
     *
     * @throws RuntimeException
     */
    private function findMerged(CodebaseTree $tree): void
    {
        $positions = [];

        foreach ($tree->classDeclaration($this->class)->stmts ?? [] as $position => $statement) {
            if ($statement instanceof ClassMethod) {
                $positions[$statement->name->toString()] = $position;
            }
        }

        if (! isset($positions[$this->merged], $positions[$this->kept])) {
            throw new RuntimeException("{$this->class} does not declare both {$this->merged} and {$this->kept}.");
        }

        $this->position = $positions[$this->merged];
    }

    /**
     * Removes the method whose calls now call the other one.
     */
    private function removeMerged(CodebaseTree $tree): void
    {
        $class = $tree->classDeclaration($this->class);

        array_splice($class->stmts, $this->position, 1);

        $tree->declaringFileOf($this->class)->markChanged();
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixture: the calls of the merged method, also as a callable, call the one that stays, and another
     * class's method of the name is left.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * The folder of the fixtures.
             */
            private const string FIXTURES = 'tests/Fixtures/RefactorTools/MergedMethods';

            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'every call of the merged method calls the one that stays, and the method goes',
                        new MethodMerger('Tests\\Fixtures\\RefactorTools\\MergedMethods\\Label', 'ofText', 'of'),
                        [
                            self::FIXTURES.'/Label.php',
                            self::FIXTURES.'/Sticker.php',
                            self::FIXTURES.'/Printer.php',
                        ],
                    ),
                ];
            }
        };
    }
}
