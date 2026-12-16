<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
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

/**
 * A method outside a command handler that calls more than one write: a dispatch of a command, or a store's write. A
 * loop of one write counts once. Each fault is "line<TAB>Class::method".
 *
 * @extends CodeValidator<string>
 */
final readonly class WritesOutsideHandlersValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * The store write.
     */
    private const string STORE_WRITE = '/^(create|update|delete|add|remove|record)/';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'writes-outside-handlers:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (self::isCommandHandler($class)) {
                continue;
            }

            $stores = self::storePropertiesOf($class);

            foreach ($class->getMethods() as $method) {
                if (self::writeCountOf($method, $stores) > 1) {
                    $faults[] = "{$method->getStartLine()}\t{$class->name}::{$method->name->toString()}";
                }
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Run several writes as one command: give it a handler that yields them in $this->atomic(...), and '
            .'dispatch that one command.';
    }

    /**
     * Whether the class is a command handler, the one place that may run several writes.
     */
    private static function isCommandHandler(Class_ $class): bool
    {
        return $class->extends instanceof Name && $class->extends->getLast() === 'CommandHandler';
    }

    /**
     * The names of the class's properties whose type is a store.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function storePropertiesOf(Class_ $class): array
    {
        $names = [];
        $constructor = $class->getMethod('__construct');
        $parameters = $constructor === null ? [] : $constructor->params;

        foreach ($parameters as $parameter) {
            $isStore = $parameter->type instanceof Name && preg_match('/(Store|Api)$/', $parameter->type->getLast()) === 1;

            if ($isStore && $parameter->var instanceof Variable && is_string($parameter->var->name)) {
                $names[] = $parameter->var->name;
            }
        }

        return $names;
    }

    /**
     * How many write calls the method holds.
     *
     * @param  ClassMethod  $method
     * @param  list<string>  $stores
     * @return int
     */
    private static function writeCountOf(ClassMethod $method, array $stores): int
    {
        $writes = NodeIndex::find($method->stmts ?? [], static fn (Node $node): bool => self::isWrite($node, $stores));

        return count($writes);
    }

    /**
     * Whether the node dispatches a new command, or calls a write of one of the class's stores.
     *
     * @param  Node  $node
     * @param  list<string>  $stores
     * @return bool
     */
    private static function isWrite(Node $node, array $stores): bool
    {
        if (! $node instanceof MethodCall || ! $node->name instanceof Identifier) {
            return false;
        }

        $method = $node->name->name;

        if ($method === 'dispatch') {
            return self::dispatchesCommand($node);
        }

        $receiver = $node->var;

        $isStoreCall = $receiver instanceof PropertyFetch
            && $receiver->name instanceof Identifier
            && in_array($receiver->name->name, $stores, true);

        return $isStoreCall && self::regexMatch(self::STORE_WRITE, $method) === 1;
    }

    /**
     * Whether the dispatch call's argument is a new command.
     */
    private static function dispatchesCommand(MethodCall $call): bool
    {
        $arguments = $call->getArgs();
        $first = $arguments === [] ? null : $arguments[0]->value;

        return $first instanceof New_
            && $first->class instanceof Name
            && str_ends_with($first->class->getLast(), 'Command');
    }

    // ----------[ Tests ]----------

    /**
     * Several writes outside a command handler are found.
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
                        'two writes are found; one write, one write in a loop, a read and a handler are not',
                        [
                            'tests/Fixtures/WritesOutsideHandlers',
                        ],
                        [
                            "19\tShelfStore::createShelfWithBook",
                        ],
                    ),
                ];
            }
        };
    }
}
