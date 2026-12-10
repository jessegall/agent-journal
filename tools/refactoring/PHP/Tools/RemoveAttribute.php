<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\NodeFinder;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\DropUnusedImports;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TakesArguments;

/**
 * Takes every use of an attribute class off the classes that carry it, and the imports left unused:
 *
 *   php tools/refactor remove-attribute App\\Some\\Attribute [--folder=Commands] [--apply]
 *
 * --folder takes them off only the classes whose path holds a folder of that name.
 */
final class RemoveAttribute extends RefactorTool implements TakesArguments
{
    // ----------[ Steps ]----------

    /**
     * @param  list<string>  $attributes  the attribute classes to take off
     * @param  string  $folder  a folder name a class's path must hold, or every class when empty
     */
    public function __construct(private readonly array $attributes, private readonly string $folder = '') {}

    public static function fromArguments(array $arguments): static
    {
        $folder = '';
        $attributes = [];

        foreach ($arguments as $argument) {
            if (str_starts_with($argument, '--folder=')) {
                $folder = substr($argument, 9);
            } elseif (trim($argument) !== '' && ! str_starts_with($argument, '--')) {
                $attributes[] = ltrim(trim($argument), '\\');
            }
        }

        return new self($attributes, $folder);
    }

    protected function steps(): array
    {
        return [
            $this->removeAttributes(...),
            DropUnusedImports::class,
        ];
    }

    private function removeAttributes(CodebaseTree $tree): void
    {
        foreach ($this->attributes as $attribute) {
            $short = ClassNameText::shortName($attribute);

            foreach ($tree->nodesOf(ClassLike::class, $short) as [$file, $class]) {
                $isOutside = $this->folder !== '' && ! str_contains($file->path, '/'.$this->folder.'/');

                if (! $isOutside && self::takeOff($class, $attribute)) {
                    $file->markChanged();
                }
            }
        }
    }

    /**
     * Takes the attribute off the class and everything in it that carries attributes (its properties, constructor
     * parameters, methods and constants), dropping a group left empty; whether anything carried it.
     */
    private static function takeOff(ClassLike $class, string $attribute): bool
    {
        $isCarried = false;
        $holders = new NodeFinder()->find([$class], static fn (Node $node) => property_exists($node, 'attrGroups'));

        foreach ($holders as $holder) {
            $isCarried = self::takeOffNode($holder, $attribute) || $isCarried;
        }

        return $isCarried;
    }

    private static function takeOffNode(Node $holder, string $attribute): bool
    {
        $isCarried = false;
        $kept = [];

        foreach ($holder->attrGroups as $group) {
            $others = array_values(array_filter(
                $group->attrs,
                static fn (Attribute $each) => CodebaseTree::resolvedNameOf($each->name) !== $attribute,
            ));
            $isCarried = $isCarried || count($others) !== count($group->attrs);

            if ($others !== []) {
                $group->attrs = $others;
                $kept[] = $group;
            }
        }

        $holder->attrGroups = $kept;

        return $isCarried;
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a class carrying the attribute beside another one.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'the attribute and its import go, and the other attribute stays',
                        RemoveAttribute::fromArguments(['Tests\\Fixtures\\RefactorTools\\RemoveAttribute\\Support\\Marked']),
                        ['tests/Fixtures/RefactorTools/RemoveAttribute/Shelf.php'],
                    ),
                ];
            }
        };
    }
}
