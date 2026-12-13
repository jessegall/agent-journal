<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\OverrideAttributeValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Marks each method that overrides a method of a parent class, or fills in one of an interface, with #[Override]. Takes
 * no arguments.
 */
final class OverrideAttributeWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->markOverrides(...),
        ];
    }

    /**
     * Puts the attribute before the other ones of every method that overrides another, and imports it.
     */
    private function markOverrides(CodebaseTree $tree): void
    {
        foreach ($tree->files(['extends', 'implements']) as $file) {
            $unmarked = [];

            foreach ($file->nodesOf(ClassLike::class) as $class) {
                $unmarked = [
                    ...$unmarked,
                    ...OverrideAttributeValidator::unmarkedOverridesOf($class),
                ];
            }

            foreach ($unmarked as $method) {
                $attribute = new AttributeGroup([new Attribute(new Name('Override'))]);

                $method->attrGroups = [
                    $attribute,
                    ...$method->attrGroups,
                ];
            }

            if ($unmarked !== []) {
                $file->import(Override::class);

                $file->markChanged();
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * An override gains the attribute and its import; any other method stays as it is.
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
                        'A method that overrides another gains #[Override].',
                        new OverrideAttributeWriter(),
                        [
                            'tests/Fixtures/RefactorTools/OverrideAttributes/Shelf.php',
                        ],
                    ),
                ];
            }
        };
    }
}
