<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The negations of a file that say less plainly what a condition without them says: a ! in front of a comparison,
 * which has an opposite operator, or in front of an && or ||, whose negation goes inside.
 *
 * @implements FileScan<array{line: int, fault: string}>
 */
final readonly class NegatedConditionScan implements FileScan
{
    /**
     * The comparisons that have an opposite operator, such as < for >=.
     */
    private const array COMPARISONS = [
        BinaryOp\Identical::class,
        BinaryOp\NotIdentical::class,
        BinaryOp\Equal::class,
        BinaryOp\NotEqual::class,
        BinaryOp\Smaller::class,
        BinaryOp\SmallerOrEqual::class,
        BinaryOp\Greater::class,
        BinaryOp\GreaterOrEqual::class,
    ];

    public function key(): string
    {
        return 'negated-condition-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $results = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, BooleanNot::class) as $negation) {
            $fault = match (true) {
                in_array($negation->expr::class, self::COMPARISONS, true) => 'a negated comparison: write the opposite operator',
                $negation->expr instanceof BinaryOp\BooleanAnd, $negation->expr instanceof BinaryOp\BooleanOr => 'a negated && or ||: negate each side and swap the operator',
                default => null,
            };

            if ($fault !== null) {
                $results[] = ['line' => $negation->getStartLine(), 'fault' => $fault];
            }
        }

        return $results;
    }
}
