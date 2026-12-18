<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use InvalidArgumentException;
use Override;
use PhpParser\Modifiers;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Makes a method public in a base class and in every class below it, so a contract can name it. Takes the method's name
 * and the full names of the base classes: public-methods title 'App\Http\Pages\PageObject' ...
 */
final class PublicMethodWriter extends RefactorTool implements ArgumentReceiver
{
    /**
     * @param  string  $method
     * @param  list<string>  $bases
     */
    public function __construct(private readonly string $method, private readonly array $bases) {}

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $method = $arguments[0] ?? throw new InvalidArgumentException('Name the method first.');
        $bases = array_map(self::fullNameOf(...), array_slice($arguments, 1));

        return new self($method, $bases);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->makePublic(...),
        ];
    }

    /**
     * Turns the protected method of that name public in every class of the bases' line.
     */
    private function makePublic(CodebaseTree $tree): void
    {
        foreach ($tree->files([$this->method]) as $file) {
            $changed = false;

            foreach ($file->nodesOf(Class_::class) as $class) {
                $method = $class->getMethod($this->method);
                $isProtected = $method instanceof ClassMethod && $method->isProtected();

                if ($isProtected && $this->descendsFromBase($tree, $class)) {
                    $method->flags = ($method->flags & ~Modifiers::PROTECTED) | Modifiers::PUBLIC;

                    $changed = true;
                }
            }

            if ($changed) {
                $file->markChanged();
            }
        }
    }

    /**
     * Whether the class is one of the bases; an anonymous class is none.
     */
    private function isBase(Class_ $class): bool
    {
        return $class->namespacedName !== null && in_array($class->namespacedName->toString(), $this->bases, true);
    }

    /**
     * Whether the class is one of the bases or stands on one of them.
     */
    private function descendsFromBase(CodebaseTree $tree, Class_ $class): bool
    {
        $current = $class;

        while ($current instanceof Class_) {
            if ($this->isBase($current)) {
                return true;
            }

            $parent = $current->extends === null ? null : CodebaseTree::resolvedNameOf($current->extends);
            $current = $parent === null ? null : $tree->classDeclaration($parent);
        }

        return false;
    }

    /**
     * The class's full name without a leading backslash.
     */
    private static function fullNameOf(string $class): string
    {
        return ltrim($class, '\\');
    }

    // ----------[ Tests ]----------

    /**
     * The method turns public in the base and the classes below it; the same name in another class stays as it is.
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
                        'A method turns public in the base and every class below it.',
                        new PublicMethodWriter('title', ['Tests\Fixtures\RefactorTools\PublicMethods\Shelf']),
                        [
                            'tests/Fixtures/RefactorTools/PublicMethods/Shelf.php',
                            'tests/Fixtures/RefactorTools/PublicMethods/BookShelf.php',
                            'tests/Fixtures/RefactorTools/PublicMethods/Lamp.php',
                        ],
                    ),
                ];
            }
        };
    }
}
