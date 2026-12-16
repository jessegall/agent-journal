<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\Expr\YieldFrom;
use PhpParser\Node\Stmt\Expression;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedTreeCache;

/**
 * Writes a yielded command that takes more than three arguments with each argument on a line of its own.
 */
final class YieldedCommandLayout
{
    /**
     * The most arguments on one line.
     */
    private const int MOST_ARGUMENTS_ON_ONE_LINE = 3;

    /**
     * @param  string  $code
     * @return string
     */
    public static function wrapped(string $code): string
    {
        if (! str_contains($code, 'yield ')) {
            return $code;
        }

        $statements = ParsedTreeCache::raw(self::class, $code);
        $yielding = array_filter(NodeIndex::findInstanceOf($statements, Expression::class), self::yields(...));
        $commands = array_filter(NodeIndex::findInstanceOf($yielding, New_::class), self::isCrowded(...));

        usort($commands, static fn (New_ $left, New_ $right) => $right->getStartFilePos() <=> $left->getStartFilePos());

        foreach ($commands as $command) {
            $code = self::withArgumentsOnLines($code, $command);
        }

        return $code;
    }

    /**
     * @param  string  $code
     * @param  New_  $command
     * @return string
     */
    private static function withArgumentsOnLines(string $code, New_ $command): string
    {
        $first = $command->args[0]->getStartFilePos();
        $last = $command->args[count($command->args) - 1]->getEndFilePos();
        $lineStart = (int) strrpos(substr($code, 0, $command->getStartFilePos()), "\n") + 1;
        $indent = str_repeat(' ', strspn($code, ' ', $lineStart));
        $lines = [];

        foreach ($command->args as $argument) {
            $lines[] = $indent.'    '.substr($code, $argument->getStartFilePos(), $argument->getEndFilePos() - $argument->getStartFilePos() + 1).',';
        }

        return substr($code, 0, $first)."\n".implode("\n", $lines)."\n".$indent.substr($code, $last + 1);
    }

    /**
     * Whether the command takes more arguments than fit a line and still stands on one.
     */
    private static function isCrowded(New_ $command): bool
    {
        return count($command->args) > self::MOST_ARGUMENTS_ON_ONE_LINE && $command->getStartLine() === $command->getEndLine();
    }

    /**
     * @param  Expression  $statement
     * @return bool
     */
    private static function yields(Expression $statement): bool
    {
        return NodeIndex::findFirst([$statement], self::isYield(...)) !== null;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isYield(Node $node): bool
    {
        return $node instanceof Yield_ || $node instanceof YieldFrom;
    }
}
