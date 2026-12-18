<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Domains\StoreInterfaceWriter;

/**
 * An engine store is a Store implementing ResourceStore, a domain's API an Api implementing DomainApi, and each method
 * of either reads through a query, dispatches a command or builds one for a caller's batch. Each fault is "line<TAB>fault".
 *
 * @extends CodeValidator<string>
 */
final readonly class StoreContractValidator extends CodeValidator
{
    /**
     * The contract of each kind, by the end of its class names.
     */
    public const array CONTRACTS = [
        'Store' => 'ResourceStore',
        'Api' => 'DomainApi',
    ];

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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'store-contract:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            array_push($faults, ...self::faultsOf($class));
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A store of the engine is named Store and implements ResourceStore, the API of a domain is named Api and '
            .'implements DomainApi, and each method of either reads records through a query or dispatches a command. Add the '
            .'interface with php tools/refactor store-interfaces --apply; move any other method out of the class.';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new StoreInterfaceWriter();
    }

    /**
     * The faults of one class.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function faultsOf(Class_ $class): array
    {
        $name = $class->name?->toString() ?? '';
        $implements = array_map(static fn (Name $interface): string => $interface->getLast(), $class->implements);
        $line = $class->getStartLine();
        $faults = [];
        $isStore = false;

        foreach (self::CONTRACTS as $ending => $contract) {
            $isNamedSo = str_ends_with($name, $ending);
            $implementsIt = in_array($contract, $implements, true);
            $isStore = $isStore || $isNamedSo || $implementsIt;

            if ($isNamedSo && ! $implementsIt) {
                $faults[] = "{$line}\t{$name} is named {$ending} and does not implement {$contract}";
            }

            if ($implementsIt && ! $isNamedSo) {
                $faults[] = "{$line}\t{$name} implements {$contract} and is not named {$ending}";
            }
        }

        if (! $isStore) {
            return $faults;
        }

        $readers = self::readersIn($class);

        foreach ($class->getMethods() as $method) {
            if ($method->name->toString() !== '__construct' && ! self::readsThrough($method, $readers)) {
                $faults[] = "{$method->getStartLine()}\t{$name}::{$method->name->toString()} neither queries nor dispatches";
            }
        }

        return $faults;
    }

    /**
     * The names of the class's methods that read records through a query or dispatch a command themselves.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function readersIn(Class_ $class): array
    {
        $readers = array_filter($class->getMethods(), self::readsOrDispatches(...));

        return array_values(array_map(static fn (ClassMethod $reader): string => $reader->name->toString(), $readers));
    }

    /**
     * Whether the method is one of the readers, or asks one of them, as the read of one record asks the read of many.
     *
     * @param  ClassMethod  $method
     * @param  list<string>  $readers
     * @return bool
     */
    private static function readsThrough(ClassMethod $method, array $readers): bool
    {
        if (in_array($method->name->toString(), $readers, true)) {
            return true;
        }

        return array_any(
            NodeIndex::findInstanceOf($method->stmts ?? [], MethodCall::class),
            static fn (MethodCall $call): bool => $call->var instanceof Variable && $call->var->name === 'this'
                && $call->name instanceof Identifier && in_array($call->name->toString(), $readers, true),
        );
    }

    /**
     * Whether the method reads records through a query or dispatches a command.
     */
    private static function readsOrDispatches(ClassMethod $method): bool
    {
        return NodeIndex::findFirst($method->stmts ?? [], self::isQueryOrDispatch(...)) !== null;
    }

    /**
     * Whether the node is a query's read, a model's static read, a list query, a dispatch, or the domain's own command
     * built for a caller to yield in its batch.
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

        $isNew = $node instanceof New_ && $node->class instanceof Name;

        return $isNew && ($node->class->getLast() === 'ListQuery' || str_ends_with($node->class->getLast(), 'Command'));
    }

    // ----------[ Tests ]----------

    /**
     * Every store implements ResourceStore and only queries or dispatches.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a store and an API without their interface, a ResourceStore not named Store, and a method that neither queries nor dispatches are found',
                        [
                            'tests/Fixtures/StoreContracts',
                        ],
                        [
                            "13\tShelfLookups implements ResourceStore and is not named Store",
                            "14\tBooksStore is named Store and does not implement ResourceStore",
                            "36\tBooksStore::titleOf neither queries nor dispatches",
                            "58\tLampsApi is named Api and does not implement DomainApi",
                        ],
                        leftAfterTool: [
                            "13\tShelfLookups implements ResourceStore and is not named Store",
                            "36\tBooksStore::titleOf neither queries nor dispatches",
                        ],
                    ),
                ];
            }
        };
    }
}
