<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;

/**
 * The calls that put a Stop's hold on an agent runtime or take a hold off it by hand, each with its line: a pause for
 * Interrupted, or a call of the hold writers the stack replaced.
 *
 * @implements FileScan<string>
 */
final readonly class StopHoldWriteScan implements FileScan
{
    /**
     * The runtime hold writers a Stop's hold went through before it moved onto the stack.
     */
    private const array HOLD_WRITERS = ['holdRuntime', 'releaseHold'];

    private const string PAUSE = 'pauseFor';

    private const string STOP_HOLD = 'Interrupted';

    public function key(): string
    {
        return 'stop-hold-writes-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $results = [];

        foreach ((new NodeFinder())->find($file->statements, self::writesStopHold(...)) as $node) {
            /** @var Expr\MethodCall|Expr\NullsafeMethodCall $node */
            $results[] = $node->getStartLine().' calls '.self::nameOf($node);
        }

        return $results;
    }

    private static function writesStopHold(Node $node): bool
    {
        if (! $node instanceof Expr\MethodCall && ! $node instanceof Expr\NullsafeMethodCall) {
            return false;
        }

        $name = self::nameOf($node);

        return in_array($name, self::HOLD_WRITERS, true) || ($name === self::PAUSE && self::pausesForStop($node));
    }

    private static function pausesForStop(Expr\MethodCall|Expr\NullsafeMethodCall $call): bool
    {
        $reason = $call->getArgs()[0]->value ?? null;

        return $reason instanceof Expr\ClassConstFetch && $reason->name instanceof Node\Identifier
            && $reason->name->toString() === self::STOP_HOLD;
    }

    private static function nameOf(Expr\MethodCall|Expr\NullsafeMethodCall $call): string
    {
        return $call->name instanceof Node\Identifier ? $call->name->toString() : '';
    }
}
