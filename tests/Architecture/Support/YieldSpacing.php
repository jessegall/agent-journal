<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\Expr\YieldFrom;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Expression;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedTreeCache;

/**
 * Writes a blank line above and below each statement that yields; yields that follow each other stand together.
 */
final class YieldSpacing
{
    public static function spaced(string $code): string
    {
        if (! str_contains($code, 'yield ')) {
            return $code;
        }

        $statements = ParsedTreeCache::raw(self::class, $code);
        $yielding = array_filter(NodeIndex::findInstanceOf($statements, Expression::class), self::yields(...));
        $lines = explode("\n", $code);
        $isYieldLine = [];

        foreach ($yielding as $statement) {
            foreach (range($statement->getStartLine(), $statement->getEndLine()) as $line) {
                $isYieldLine[$line] = true;
            }
        }

        return implode("\n", self::withBlankLinesAround($lines, $isYieldLine));
    }

    /**
     * @param  list<string>  $lines
     * @param  array<int, true>  $isYieldLine  by line number, counted from one
     * @return list<string>
     */
    private static function withBlankLinesAround(array $lines, array $isYieldLine): array
    {
        $written = [];

        foreach ($lines as $index => $line) {
            $number = $index + 1;

            if (trim($line) === '' && isset($isYieldLine[$number - 1], $isYieldLine[$number + 1])) {
                continue;
            }

            $isYield = isset($isYieldLine[$number]);
            $follows = isset($isYieldLine[$number - 1]) || self::followsYieldAcrossBlank($lines, $isYieldLine, $index);

            if ($isYield !== $follows && self::needsBlankBetween($written, $line)) {
                $written[] = '';
            }

            $written[] = $line;
        }

        return $written;
    }

    /**
     * Whether a blank line belongs between what is written and the next line: none after an opening brace, before a
     * closing one, or where one stands already.
     *
     * @param  list<string>  $written
     * @return bool
     */
    private static function needsBlankBetween(array $written, string $next): bool
    {
        $last = trim($written[count($written) - 1] ?? '');

        return $last !== '' && ! str_ends_with($last, '{') && trim($next) !== '' && ! str_starts_with(trim($next), '}');
    }

    /**
     * Whether the line stands right after a blank line that parted two yields, which is left out.
     *
     * @param  list<string>  $lines
     * @param  array<int, true>  $isYieldLine
     * @return bool
     */
    private static function followsYieldAcrossBlank(array $lines, array $isYieldLine, int $index): bool
    {
        return $index > 0 && trim($lines[$index - 1]) === '' && isset($isYieldLine[$index - 1], $isYieldLine[$index + 1]);
    }

    private static function yields(Stmt $statement): bool
    {
        return NodeIndex::findFirst([$statement], self::isYield(...)) !== null;
    }

    private static function isYield(Node $node): bool
    {
        return $node instanceof Yield_ || $node instanceof YieldFrom;
    }
}
