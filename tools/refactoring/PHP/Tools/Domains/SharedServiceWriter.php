<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use Illuminate\Container\Attributes\Scoped;
use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Interface_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Architecture\SharedServiceValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Marks each readonly service that several classes ask for with #[Scoped], so the container makes it once for a request.
 *
 *   php tools/refactor shared-services [--apply]
 */
final class SharedServiceWriter extends RefactorTool
{
    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->markServices(...)];
    }

    /**
     * Puts the attribute before the other ones of every service the rule finds, and imports it.
     */
    private function markServices(CodebaseTree $tree): void
    {
        $facts = [];

        foreach ($tree->files(['readonly class', '__construct', '#[Bind', 'ServiceProvider']) as $file) {
            $facts[$file->path] = SharedServiceValidator::factsOf($file->statements, $file->path);
        }

        $unshared = SharedServiceValidator::unsharedIn($facts);

        foreach ($tree->files(['readonly', '#[Bind']) as $file) {
            foreach ([...$file->nodesOf(Class_::class), ...$file->nodesOf(Interface_::class)] as $class) {
                $name = $class->namespacedName;

                if ($name === null || ! isset($unshared[$name->toString()])) {
                    continue;
                }

                $class->attrGroups = [new AttributeGroup([new Attribute(new Name('Scoped'))]), ...$class->attrGroups];

                $file->import(Scoped::class);
                $file->markChanged();
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * A readonly service three classes ask for gains the attribute and its import, also behind its contract.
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
                        'A service that is asked for often gains #[Scoped].',
                        new SharedServiceWriter(),
                        ['tests/Fixtures/RefactorTools/SharedServices/Shelves.php'],
                    ),
                ];
            }
        };
    }
}
