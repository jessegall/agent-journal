<?php

declare(strict_types=1);

namespace Tools\PageReloads;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\NodeVisitorAbstract;

/**
 * Takes the closure that reads the value out of each call, so only the code that says when to read it again is left.
 */
final class ReadClosureRemover extends NodeVisitorAbstract
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function enterNode(Node $node): null
    {
        if ($node instanceof Expr\CallLike && ! $node->isFirstClassCallable() && self::startsWithReading($node)) {
            array_shift($node->args);
        }

        return null;
    }

    /**
     * Whether the first of several arguments is a closure or a method given as one.
     */
    private static function startsWithReading(Expr\CallLike $call): bool
    {
        $first = $call->getRawArgs()[0] ?? null;
        $value = $first instanceof Arg ? $first->value : null;

        return count($call->getRawArgs()) > 1 && match (true) {
            $value instanceof Expr\Closure, $value instanceof Expr\ArrowFunction => true,
            $value instanceof Expr\MethodCall => $value->isFirstClassCallable(),
            default => false,
        };
    }
}
