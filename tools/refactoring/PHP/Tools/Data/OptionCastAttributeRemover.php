<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Data;

use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Property;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Data\OptionCastAttributeValidator;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what OptionCastAttributeValidator finds: each attribute that names OptionCast alone goes, and its group with it
 * when nothing else stands in it. Takes no arguments.
 */
final class OptionCastAttributeRemover extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->removeAttributes(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * Takes every attribute the rule finds off its property.
     */
    private function removeAttributes(CodebaseTree $tree): void
    {
        foreach ($tree->files(['OptionCast']) as $file) {
            $properties = [
                ...$file->nodesOf(Property::class),
                ...$file->nodesOf(Param::class),
            ];

            foreach ($properties as $property) {
                $found = OptionCastAttributeValidator::attributesIn([$property]);

                if ($found === []) {
                    continue;
                }

                $property->attrGroups = self::groupsWithout(array_values($property->attrGroups), $found);

                $file->markChanged();
            }
        }
    }

    /**
     * The attribute groups without the attributes found, and without a group left empty.
     *
     * @param  list<AttributeGroup>  $groups
     * @param  list<Attribute>  $found
     * @return list<AttributeGroup>
     */
    private static function groupsWithout(array $groups, array $found): array
    {
        $kept = [];

        foreach ($groups as $group) {
            $group->attrs = array_values(array_filter($group->attrs, static fn (Attribute $attribute): bool => ! in_array($attribute, $found, true)));

            if ($group->attrs !== []) {
                $kept[] = $group;
            }
        }

        return $kept;
    }

    // ----------[ Tests ]----------

    /**
     * An attribute naming OptionCast alone goes; one naming the class it holds, and another attribute beside it, stay.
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
                        'An attribute naming OptionCast alone goes with its empty group; a class cast and a neighbour stay.',
                        new OptionCastAttributeRemover(),
                        [
                            'tests/Fixtures/RefactorTools/OptionCastAttributes/ShelfData.php',
                        ],
                    ),
                ];
            }
        };
    }
}
