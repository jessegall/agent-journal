<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use Illuminate\Container\Attributes\Scoped;
use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Pages\ScopedRequestValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Marks each form request with #[Scoped], so the container makes it once for a request. Takes no arguments.
 */
final class ScopedRequestWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->markRequests(...)];
    }

    /**
     * Puts the attribute before the other ones of every form request that can be made, and imports it.
     */
    private function markRequests(CodebaseTree $tree): void
    {
        foreach ($tree->files('extends') as $file) {
            foreach (array_filter($file->nodesOf(Class_::class), ScopedRequestValidator::isUnmarkedRequest(...)) as $class) {
                $class->attrGroups = [new AttributeGroup([new Attribute(new Name('Scoped'))]), ...$class->attrGroups];

                $file->import(Scoped::class);
                $file->markChanged();
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * A form request gains the attribute and its import; a base, a marked one and any other class stay as they are.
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
                        'A form request gains #[Scoped].',
                        new ScopedRequestWriter(),
                        ['tests/Fixtures/RefactorTools/ScopedRequests/ShelfRequest.php'],
                    ),
                ];
            }
        };
    }
}
