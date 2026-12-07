<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds if and elseif conditions that ask more than one question or ask it without a name.
 *
 * @implements FileScan<array{line: int, condition: string}>
 */
final class NamedIfScan implements FileScan
{
    public function key(): string
    {
        return 'named-if';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $findings = [];

        foreach (self::conditionsIn($file) as $condition) {
            $start = $condition->getStartFilePos();
            $length = $condition->getEndFilePos() + 1 - $start;
            $findings[] = [
                'line' => $condition->getStartLine(),
                'condition' => substr($file->code, $start, $length),
            ];
        }

        return $findings;
    }

    /** @return iterable<Expr> */
    public static function conditionsIn(ParsedFile $file): iterable
    {
        $finder = new NodeFinder();

        foreach ($finder->find($file->statements, self::isConditional(...)) as $statement) {
            if (($statement instanceof Stmt\If_ || $statement instanceof Stmt\ElseIf_)
                && ! self::isNamedQuestion($statement->cond)) {
                yield $statement->cond;
            }
        }
    }

    private static function isConditional(Node $node): bool
    {
        return $node instanceof Stmt\If_ || $node instanceof Stmt\ElseIf_;
    }

    private static function isNamedQuestion(Expr $condition): bool
    {
        $question = $condition instanceof Expr\BooleanNot ? $condition->expr : $condition;

        if (self::hasUnnamedQuestion($question)) {
            return false;
        }

        return $question instanceof Expr\Variable
            || $question instanceof Expr\MethodCall
            || $question instanceof Expr\NullsafeMethodCall
            || $question instanceof Expr\StaticCall
            || self::comparesWithConstant($question);
    }

    private static function hasUnnamedQuestion(Expr $expression): bool
    {
        return new NodeFinder()->findFirst([$expression], static fn (Node $node) => $node instanceof Expr\FuncCall
            || $node instanceof Expr\BinaryOp\BooleanAnd
            || $node instanceof Expr\BinaryOp\BooleanOr
            || $node instanceof Expr\BinaryOp\LogicalAnd
            || $node instanceof Expr\BinaryOp\LogicalOr
            || $node instanceof Expr\BinaryOp\LogicalXor) !== null;
    }

    private static function comparesWithConstant(Expr $expression): bool
    {
        if (! $expression instanceof Expr\BinaryOp) {
            return false;
        }

        $compares = in_array($expression->getOperatorSigil(), ['===', '!==', '==', '!=', '<', '>', '<=', '>='], true);

        return $compares && (self::isConstant($expression->left) || self::isConstant($expression->right));
    }

    private static function isConstant(Expr $value): bool
    {
        return $value instanceof Expr\ConstFetch
            || ($value instanceof Expr\ClassConstFetch && $value->name instanceof Node\Identifier)
            || ($value instanceof Expr\PropertyFetch && $value->var instanceof Expr\ClassConstFetch
                && $value->name instanceof Node\Identifier && in_array($value->name->name, ['name', 'value'], true));
    }
}
