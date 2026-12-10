<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use PhpParser\Node\Attribute;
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
 *   php tools/refactor remove-attribute App\\Bus\\Attributes\\HandledBy [--apply]
 */
final class RemoveAttribute extends RefactorTool implements TakesArguments
{
    // ----------[ Steps ]----------

    /**
     * @param  list<string>  $attributes  the attribute classes to take off
     */
    public function __construct(private readonly array $attributes) {}

    public static function fromArguments(array $arguments): static
    {
        $attributes = array_map(static fn (string $argument) => ltrim(trim($argument), '\\'), $arguments);

        return new self(array_values(array_filter($attributes)));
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
                if (self::takeOff($class, $attribute)) {
                    $file->markChanged();
                }
            }
        }
    }

    /**
     * Takes the attribute off the class, dropping a group left empty; whether the class carried it.
     */
    private static function takeOff(ClassLike $class, string $attribute): bool
    {
        $isCarried = false;
        $kept = [];

        foreach ($class->attrGroups as $group) {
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

        $class->attrGroups = $kept;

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
