<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Edits;

use Override;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use ReflectionProperty;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\FailureSkipper;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Deletes each listed method, given as Class::method, that nothing calls: a method some file still names, as
 * Class::method( on its class, or self:: or static:: or $this-> in its own file, is left and printed on stderr.
 */
final class MethodRemover extends RefactorTool implements ArgumentReceiver, FailureSkipper
{

    // ----------[ Steps ]----------

    /**
     * @param  list<array{string, string}>  $methods  each method's class and name
     */
    public function __construct(private readonly array $methods) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $methods = [];

        foreach ($arguments as $argument) {
            $named = trim(explode('#', $argument, 2)[0]);

            if (str_contains($named, '::')) {
                [$class, $method] = explode('::', ltrim($named, '\\'), 2);

                $methods[] = [
                    $class,
                    $method,
                ];
            }
        }

        return new self($methods);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->removeMethods(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function removeMethods(CodebaseTree $tree): void
    {
        foreach ($this->methods as [$class, $method]) {
            $file = $tree->declaringFileOf($class);
            $declaration = $tree->classDeclaration($class);

            if ($file === null || $declaration === null || $declaration->getMethod($method) === null) {
                fwrite(STDERR, "{$class}::{$method} is not declared in the codebase\n");

                continue;
            }

            if ($this->isCalled($tree, $file, $class, $method)) {
                fwrite(STDERR, "{$class}::{$method} is still called: left\n");

                continue;
            }

            self::remove($file, $declaration, $method);
        }
    }

    /**
     * Whether a file names the method: on its class from anywhere, or on itself in its own file.
     */
    private function isCalled(CodebaseTree $tree, TreeFile $file, string $class, string $method): bool
    {
        $short = ClassNameText::shortName($class);

        foreach ($tree->files("{$short}::{$method}(") as $other) {
            if ($tree->codeOf($other->path)->filter(str_contains(?, "{$short}::{$method}("))->isDefined()) {
                return true;
            }
        }

        $declared = $tree->codeOf($file->path);

        foreach ([
            "self::{$method}(",
            "static::{$method}(",
            "\$this->{$method}(",
        ] as $call) {
            if ($declared->filter(str_contains(?, $call))->isDefined()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  TreeFile  $file
     * @param  ClassLike  $declaration
     * @param  string  $method
     * @return void
     */
    private static function remove(TreeFile $file, ClassLike $declaration, string $method): void
    {
        $declaration->stmts = array_values(array_filter(
            $declaration->stmts,
            static fn ($member): bool => ! $member instanceof ClassMethod || $member->name->toString() !== $method,
        ));

        $file->markChanged();
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say.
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
                        'a method nothing calls is deleted, and one its class calls on itself stays',
                        MethodRemover::fromArguments([
                            'Tests\\Fixtures\\RefactorTools\\RemoveMethods\\Shelf::unused',
                            'Tests\\Fixtures\\RefactorTools\\RemoveMethods\\Shelf::called',
                        ]),
                        [
                            'tests/Fixtures/RefactorTools/RemoveMethods/Shelf.php',
                        ],
                    ),
                ];
            }

            public function test_the_methods_are_read_as_class_and_name_with_comments_left_out(): void
            {
                $tool = MethodRemover::fromArguments([
                    'App\\Shelf::unused # nothing calls it',
                    '# a comment alone',
                    '\\App\\Shelf::called',
                ]);

                $methods = new ReflectionProperty($tool, 'methods');

                $this->assertSame([['App\\Shelf', 'unused'], ['App\\Shelf', 'called']], $methods->getValue($tool));
            }
        };
    }
}
