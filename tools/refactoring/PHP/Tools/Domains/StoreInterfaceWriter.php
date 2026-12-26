<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Domains\Contracts\ResourceStore;
use Override;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Makes every class named Store implement ResourceStore. Takes no arguments.
 */
final class StoreInterfaceWriter extends RefactorTool
{
    /**
     * The interface of each kind, by the end of its class names.
     */
    private const array INTERFACES = [
        'Store' => ResourceStore::class,
        'Api' => DomainApi::class,
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->addStoreInterface(...)];
    }

    /**
     * Adds the interface its name asks for to each class named Store or Api that has it neither itself nor through its
     * own contract.
     */
    private function addStoreInterface(CodebaseTree $tree): void
    {
        $types = new TypeFamilyIndex($tree);

        foreach (self::INTERFACES as $ending => $interface) {
            foreach ($tree->nodesOf(Class_::class, $ending) as [$file, $class]) {
                $short = class_basename($interface);
                $isNamedSo = $class->name !== null && str_ends_with($class->name->toString(), $ending);
                $hasInterface = in_array($interface, $types->ancestorsOfDeclaration($class), true);

                if ($isNamedSo && ! $hasInterface) {
                    $class->implements[] = new Name($short);

                    $file->import($interface);

                    $file->markChanged();
                }
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * A class named Store gains the interface, and one that has it is left alone.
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
                        'Every class named Store implements ResourceStore.',
                        new StoreInterfaceWriter(),
                        ['tests/Fixtures/RefactorTools/StoreInterfaces/Stores.php'],
                    ),
                    new ToolFixtureCase(
                        'A store and an API that have the interface through their own contract are left alone.',
                        new StoreInterfaceWriter(),
                        [
                            'tests/Fixtures/RefactorTools/StoreInterfaces/ContractStores.php',
                            'tests/Fixtures/RefactorTools/StoreInterfaces/Contracts/BenchesStore.php',
                            'tests/Fixtures/RefactorTools/StoreInterfaces/Contracts/StoolsApi.php',
                        ],
                    ),
                ];
            }
        };
    }
}
