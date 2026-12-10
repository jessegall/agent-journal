<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * Finds if and elseif conditions that ask more than one question or ask it without a name.
 *
 * @extends ArchitectureValidator<array{line: int, condition: string}>
 */
final readonly class NamedIfScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'named-if-v4';
    }

    public function collect(ParsedFile $file): array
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
        foreach (NodeIndex::find($file->statements, self::isConditional(...)) as $statement) {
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

    public static function isNamedQuestion(Expr $condition): bool
    {
        $question = $condition instanceof Expr\BooleanNot ? $condition->expr : $condition;

        if ($question instanceof Expr\FuncCall) {
            return ! self::hasUnnamedQuestion($question->args);
        }

        if (self::hasUnnamedQuestion([$question])) {
            return false;
        }

        return $question instanceof Expr\Variable
            || $question instanceof Expr\PropertyFetch
            || $question instanceof Expr\NullsafePropertyFetch
            || $question instanceof Expr\StaticPropertyFetch
            || $question instanceof Expr\MethodCall
            || $question instanceof Expr\NullsafeMethodCall
            || $question instanceof Expr\StaticCall
            || $question instanceof Expr\Isset_
            || $question instanceof Expr\Instanceof_
            || self::comparesWithConstant($question);
    }

    /**
     * Whether the nodes hold a call or a joined condition: a question that needs a name of its own.
     *
     * @param  array<Node>  $nodes
     */
    private static function hasUnnamedQuestion(array $nodes): bool
    {
        return NodeIndex::findFirst($nodes, static fn (Node $node) => $node instanceof Expr\FuncCall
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
            || $value instanceof Node\Scalar
            || ($value instanceof Expr\Array_ && $value->items === [])
            || ($value instanceof Expr\ClassConstFetch && $value->name instanceof Node\Identifier)
            || ($value instanceof Expr\PropertyFetch && $value->var instanceof Expr\ClassConstFetch
                && $value->name instanceof Node\Identifier && in_array($value->name->name, ['name', 'value'], true));
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('compound guards and comparisons are listed but named questions and plain calls pass', ['tests/Fixtures/NamedIf/Release.php'], [['line' => 17, 'condition' => '$version !== null && ! ctype_digit($version)'], ['line' => 27, 'condition' => '$version === $previous']]), new FixtureCase('the fixer applies reviewed names with the needed parameters', ['tests/Fixtures/NamedIfApplied', 'tests/Fixtures/NamedIf/Release.php'], [['line' => 17, 'condition' => '$version !== null && ! ctype_digit($version)'], ['line' => 27, 'condition' => '$version === $previous']])];
    }
}
