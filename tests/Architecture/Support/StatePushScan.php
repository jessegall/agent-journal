<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Agents\States\Delivery\StateEventDelivery;
use App\Sessions\States\Support\SessionStateLifecycle;
use App\States\AddressedStackPush;
use App\States\AgentStack;
use App\States\AgentStacks;
use App\States\AgentState;
use App\States\Contracts\Work\AgentStacks as AgentStacksContract;
use App\States\Contracts\Work\StackEditor;
use App\States\EngineStacks;
use App\States\Mutations\StatePush;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;

/** @implements FileScan<int> */
final readonly class StatePushScan implements FileScan
{
    private const array ENGINE = [
        AgentStack::class,
        AgentStacks::class,
        EngineStacks::class,
        AddressedStackPush::class,
        StateEventDelivery::class,
        StatePush::class,
        SessionStateLifecycle::class,
    ];

    private const array STACK_TYPES = [AgentStacks::class, AgentStacksContract::class, StackEditor::class, StatePush::class];

    private const array METHODS = [
        'activateForCaller', 'liftForCaller', 'offerFor', 'pushFor', 'pushForSession', 'pushOnceFor',
        'pushOnceForSession', 'pushOverReplyState', 'withLiveFrameLifted', 'withStateOnTop',
    ];

    public function key(): string
    {
        return 'state-pushes-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $classes = $finder->findInstanceOf($file->statements, ClassLike::class);
        $findings = [];

        foreach ($classes as $class) {
            $name = $class->namespacedName?->toString();

            if ($name !== null && (in_array($name, self::ENGINE, true) || is_a($name, AgentState::class, true))) {
                continue;
            }

            $stackTypes = $finder->find($class->stmts, self::isStackType(...));

            foreach ($finder->find($class->stmts, self::isMethodCall(...)) as $call) {
                if (! $call->name instanceof Identifier) {
                    continue;
                }

                $method = $call->name->toString();

                if (in_array($method, self::METHODS, true)
                    || ($stackTypes !== [] && in_array($method, ['push', 'lift', 'activate'], true))) {
                    $findings[] = $call->getStartLine();
                }
            }
        }

        return $findings;
    }

    private static function isStackType(Node $node): bool
    {
        return $node instanceof Name && in_array($node->toString(), self::STACK_TYPES, true);
    }

    private static function isMethodCall(Node $node): bool
    {
        return $node instanceof MethodCall || $node instanceof NullsafeMethodCall;
    }
}
