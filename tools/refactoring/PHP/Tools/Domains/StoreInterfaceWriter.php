<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use App\Engine\Domains\Contracts\ResourceStore;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Makes every class named Store implement ResourceStore. Takes no arguments.
 */
final class StoreInterfaceWriter extends RefactorTool
{
    // ----------[ Steps ]----------

    protected function steps(): array
    {
        return [
            $this->addStoreInterface(...),
        ];
    }

    /**
     * Adds the interface to each class named Store that lacks it.
     */
    private function addStoreInterface(CodebaseTree $tree): void
    {
        foreach ($tree->nodesOf(Class_::class, 'Store') as [$file, $class]) {
            $name = $class->name?->toString() ?? '';
            $implements = array_map(static fn (Name $interface): string => $interface->getLast(), $class->implements);
            $lacksInterface = str_ends_with($name, 'Store') && ! in_array('ResourceStore', $implements, true);

            if ($lacksInterface) {
                $class->implements[] = new Name('ResourceStore');
                $file->import(ResourceStore::class);
                $file->markChanged();
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * A class named Store gains the interface, and one that has it is left alone.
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
                        'Every class named Store implements ResourceStore.',
                        new StoreInterfaceWriter(),
                        ['tests/Fixtures/RefactorTools/StoreInterfaces/Stores.php'],
                    ),
                ];
            }
        };
    }
}
