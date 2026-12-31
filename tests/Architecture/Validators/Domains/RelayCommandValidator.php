<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\FuncCall;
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

/**
 * A command whose handler only sends other commands: a relay, which code once needed to send several commands from a
 * listener, job or controller. Its callers send the commands themselves. Each fault is "line<TAB>Handler only sends
 * other commands".
 *
 * @extends CodeValidator<string>
 */
final readonly class RelayCommandValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'relay-command:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $handle = $class->getMethod('handle');

            if ($handle === null || ! HandlerAssertValidator::isHandler($class) || ! self::isRelay($handle)) {
                continue;
            }

            $faults[] = "{$handle->getStartLine()}\t{$class->name} only sends other commands";
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A command whose handler only sends other commands is a relay: a listener, job, controller or API method '
            .'may send several commands itself. Let each caller send the inner commands and delete the relay command, '
            .'its handler and its Data.';
    }

    /**
     * Whether the method sends at least one command and does nothing else: no call and no other object made outside
     * the commands it builds.
     */
    private static function isRelay(ClassMethod $handle): bool
    {
        $statements = $handle->stmts ?? [];
        $commands = NodeIndex::findOfTypes($statements, [Node\Expr\New_::class], self::isCommandMade(...));
        $inside = [];

        foreach ($commands as $command) {
            foreach (NodeIndex::findOfTypes(
                [$command],
                [
                    Node\Expr\MethodCall::class,
                    Node\Expr\StaticCall::class,
                    Node\Expr\FuncCall::class,
                    Node\Expr\New_::class,
                ],
                self::isWork(...),
            ) as $node) {
                $inside[spl_object_id($node)] = true;
            }
        }

        foreach (NodeIndex::findOfTypes(
            $statements,
            [
                Node\Expr\MethodCall::class,
                Node\Expr\StaticCall::class,
                Node\Expr\FuncCall::class,
                Node\Expr\New_::class,
            ],
            self::isWork(...),
        ) as $node) {
            $isSending = self::isDispatch($node) || self::isCommandMade($node);

            if (! isset($inside[spl_object_id($node)]) && ! $isSending) {
                return false;
            }
        }

        return $commands !== [] && ! self::handsResultOn($statements, $commands);
    }

    /**
     * Whether one of the commands takes what dispatching an earlier one gave back, which makes them one piece of work.
     *
     * @param  array<Node>  $statements
     * @param  array<Node>  $commands
     * @return bool
     */
    private static function handsResultOn(array $statements, array $commands): bool
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($statements, Assign::class) as $assign) {
            if (self::isDispatch($assign->expr) && $assign->var instanceof Variable) {
                $results[] = $assign->var->name;
            }
        }

        $taken = NodeIndex::findInstanceOf($commands, Variable::class);

        return array_any($taken, static fn (Variable $variable): bool => in_array($variable->name, $results, true));
    }

    /**
     * Whether the node makes a command: a new object of a class named ...Command.
     */
    private static function isCommandMade(Node $node): bool
    {
        return $node instanceof New_ && $node->class instanceof Name && str_ends_with($node->class->getLast(), 'Command');
    }

    /**
     * Whether the node does work of its own: a call of any kind, or a new object.
     */
    private static function isWork(Node $node): bool
    {
        return $node instanceof MethodCall
            || $node instanceof StaticCall
            || $node instanceof FuncCall
            || $node instanceof New_;
    }

    /**
     * Whether the node dispatches a command it is handed, through a bus's dispatch.
     */
    private static function isDispatch(Node $node): bool
    {
        return $node instanceof MethodCall && $node->name instanceof Identifier && $node->name->toString() === 'dispatch';
    }

    // ----------[ Tests ]----------

    /**
     * A handler that only yields or dispatches commands is found; one that calls a model or yields a job is not.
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
                        'a handler that only sends commands is found; one that changes a model, sends a job or hands one command the result of another is not',
                        ['tests/Fixtures/RelayCommands'],
                        ["17\tShelveBooksHandler only sends other commands"],
                    ),
                ];
            }
        };
    }
}
