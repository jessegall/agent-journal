<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Domains\StoreInterfaceWriter;

/**
 * A store is a class named Store that implements ResourceStore, and each of its methods reads records through a query
 * or dispatches a command: a class named Store without the interface, a ResourceStore not named Store, and a store
 * method that does neither. Each fault is "line<TAB>fault".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class StoreContractValidator extends ArchitectureValidator
{
    public const string CONTRACT = 'ResourceStore';

    /**
     * The calls that end a query in a read or an aggregate.
     */
    private const array QUERY_ENDS = [
        'get',
        'first',
        'option',
        'exists',
        'count',
        'pluck',
        'find',
        'findOrFail',
        'findMany',
        'sum',
        'max',
        'min',
        'value',
        'paginate',
        'all',
    ];

    /**
     * The static reads a model offers.
     */
    private const array STATIC_READS = [
        'query',
        'findById',
    ];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'store-contract:1';
    }

    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            array_push($faults, ...self::faultsOf($class));
        }

        return $faults;
    }

    public function message(): string
    {
        return 'A store is named Store and implements ResourceStore, and each of its methods reads records through a query '
            .'or dispatches a command. Add the interface with php tools/refactor store-interfaces --apply; move any other '
            .'method out of the store.';
    }

    public function fixingTool(): RefactorTool
    {
        return new StoreInterfaceWriter();
    }

    /**
     * The faults of one class.
     *
     * @return list<string>
     */
    private static function faultsOf(Class_ $class): array
    {
        $name = $class->name?->toString() ?? '';
        $isNamedStore = str_ends_with($name, 'Store');
        $implements = array_map(static fn (Name $interface): string => $interface->getLast(), $class->implements);
        $isStore = in_array(self::CONTRACT, $implements, true);
        $line = $class->getStartLine();
        $faults = [];

        if ($isNamedStore && ! $isStore) {
            $faults[] = "{$line}\t{$name} is named Store and does not implement ".self::CONTRACT;
        }

        if ($isStore && ! $isNamedStore) {
            $faults[] = "{$line}\t{$name} implements ".self::CONTRACT.' and is not named Store';
        }

        if (! $isStore && ! $isNamedStore) {
            return $faults;
        }

        foreach ($class->getMethods() as $method) {
            if ($method->name->toString() !== '__construct' && ! self::readsOrDispatches($method)) {
                $faults[] = "{$method->getStartLine()}\t{$name}::{$method->name->toString()} neither queries nor dispatches";
            }
        }

        return $faults;
    }

    /**
     * Whether the method reads records through a query or dispatches a command.
     */
    private static function readsOrDispatches(ClassMethod $method): bool
    {
        return NodeIndex::findFirst($method->stmts ?? [], self::isQueryOrDispatch(...)) !== null;
    }

    /**
     * Whether the node is a query's read, a model's static read, a list query or a dispatch.
     */
    private static function isQueryOrDispatch(Node $node): bool
    {
        if ($node instanceof MethodCall && $node->name instanceof Identifier) {
            $method = $node->name->toString();

            return $method === 'dispatch' || in_array($method, self::QUERY_ENDS, true);
        }

        if ($node instanceof StaticCall && $node->name instanceof Identifier) {
            return in_array($node->name->toString(), self::STATIC_READS, true);
        }

        return $node instanceof New_ && $node->class instanceof Name && $node->class->getLast() === 'ListQuery';
    }

    // ----------[ Tests ]----------

    /**
     * Every store implements ResourceStore and only queries or dispatches.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a store without the interface, a ResourceStore not named Store, and a method that neither queries nor dispatches are found',
                        ['tests/Fixtures/StoreContracts'],
                        [
                            "12\tShelfLookups implements ResourceStore and is not named Store",
                            "13\tBooksStore is named Store and does not implement ResourceStore",
                            "35\tBooksStore::titleOf neither queries nor dispatches",
                        ],
                        leftAfterTool: [
                            "12\tShelfLookups implements ResourceStore and is not named Store",
                            "35\tBooksStore::titleOf neither queries nor dispatches",
                        ],
                    ),
                ];
            }
        };
    }
}
