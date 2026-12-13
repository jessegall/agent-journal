<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use App\Engine\States\Attributes\Hook;
use App\Engine\States\Enums\HookType;
use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\HookHandlerReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Marks each method named for a hook type (onToolRequested) that takes a hook call with #[Hook(HookType::...)], and
 * renames each marked method to on<Type> for the type it is marked with. Takes no arguments.
 */
final class HookAttributeWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->markHandlers(...),
        ];
    }

    /**
     * Adds the attribute to every unmarked hook handler and imports what it names.
     */
    private function markHandlers(CodebaseTree $tree): void
    {
        foreach ($tree->files('HookCall') as $file) {
            $unmarked = HookHandlerReader::unmarkedIn($file->statements);

            foreach ($unmarked as [$method, $case]) {
                $type = new ClassConstFetch(new Name('HookType'), $case);
                $attribute = new Attribute(new Name('Hook'), [new Arg($type)]);

                $method->attrGroups[] = new AttributeGroup([$attribute]);
            }

            $misnamed = HookHandlerReader::misnamedIn($file->statements);

            foreach ($misnamed as [$method, $case]) {
                $method->name = new Identifier("on{$case}");
            }

            if ($misnamed !== []) {
                $file->markChanged();
            }

            if ($unmarked !== []) {
                $file->importAll([Hook::class, HookType::class]);

                $file->markChanged();
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * An unmarked handler gains its attribute; a marked one stays as it is.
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
                        'An unmarked hook handler gains #[Hook(HookType::...)].',
                        new HookAttributeWriter(),
                        [
                            'tests/Fixtures/RefactorTools/HookAttributes/ShelfState.php',
                        ],
                    ),
                ];
            }
        };
    }
}
