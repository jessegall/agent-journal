<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use Closure;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BinaryOp\BooleanAnd;
use PhpParser\Node\Expr\BinaryOp\BooleanOr;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\Exit_;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Stmt\Break_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Continue_;
use PhpParser\Node\Stmt\ElseIf_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Return_;

/**
 * Reads whether a check that a value is there guards a read of it, by the comparisons the caller says are such a check.
 */
final readonly class PresenceGuardReader
{
    /**
     * @param  Closure(BinaryOp): bool  $isPresenceTest  whether the comparison holds only when the value is there
     * @param  Closure(BinaryOp): bool  $isAbsenceTest  whether the comparison holds only when the value is missing
     */
    public function __construct(
        private Closure $isPresenceTest,
        private Closure $isAbsenceTest,
    ) {}

    /**
     * Whether a comparison that holds only when the value is there guards the read: its branch, the right
     * side of its && or ||, or the statements after an if that leaves when the value is missing.
     */
    public function isGuarded(Expr $read): bool
    {
        $child = $read;
        $node = $read->getAttribute('parent');

        while ($node instanceof Node) {
            if ($this->guardsBranch($node, $child) || $this->guardsAfterExit($node, $child)) {
                return true;
            }

            if ($node instanceof ClassMethod) {
                return false;
            }

            $child = $node;
            $node = $node->getAttribute('parent');
        }

        return false;
    }

    /**
     * Whether the node runs its child only when the value is there.
     */
    private function guardsBranch(Node $node, Node $child): bool
    {
        return match (true) {
            $node instanceof If_ => $this->guardsIfBranch($node, $child),
            $node instanceof ElseIf_ => in_array($child, $node->stmts, true) && $this->isDefinedWhenTrue($node->cond),
            $node instanceof Ternary => $this->guardsTernaryBranch($node, $child),
            $node instanceof BooleanAnd => $child === $node->right && $this->isDefinedWhenTrue($node->left),
            $node instanceof BooleanOr => $child === $node->right && $this->isDefinedWhenFalse($node->left),
            default => false,
        };
    }

    /**
     * Whether the child is the if's own branch of a condition that holds only for a value, or a later branch of one that
     * fails for every value.
     */
    private function guardsIfBranch(If_ $if, Node $child): bool
    {
        if (in_array($child, $if->stmts, true)) {
            return $this->isDefinedWhenTrue($if->cond);
        }

        $isLaterBranch = $child === $if->else || in_array($child, $if->elseifs, true);

        return $isLaterBranch && $this->isDefinedWhenFalse($if->cond);
    }

    /**
     * Whether the child is the branch of the ternary that runs only for a value.
     */
    private function guardsTernaryBranch(Ternary $ternary, Node $child): bool
    {
        if ($ternary->if !== null && $child === $ternary->if) {
            return $this->isDefinedWhenTrue($ternary->cond);
        }

        return $child === $ternary->else && $this->isDefinedWhenFalse($ternary->cond);
    }

    /**
     * Whether an if before the child, in the same statements, leaves when the value is missing.
     */
    private function guardsAfterExit(Node $node, Node $child): bool
    {
        $statements = property_exists($node, 'stmts') && is_array($node->stmts) ? array_values($node->stmts) : [];
        $position = array_search($child, $statements, true);

        if ($position === false) {
            return false;
        }

        $previousStatements = array_slice($statements, 0, $position);

        return array_any($previousStatements, $this->isExitGuard(...));
    }

    /**
     * Whether the statement is an if without other branches that leaves when the value is missing.
     */
    private function isExitGuard(Node $statement): bool
    {
        $isLoneIf = $statement instanceof If_ && $statement->elseifs === [] && $statement->else === null;

        return $isLoneIf && self::leaves($statement->stmts) && $this->isDefinedWhenFalse($statement->cond);
    }

    /**
     * Whether the statements end in a return, a throw, an exit, a break or a continue.
     *
     * @param  array<Node>  $statements
     * @return bool
     */
    private static function leaves(array $statements): bool
    {
        $last = end($statements);
        $isLeavingExpression = $last instanceof Expression && ($last->expr instanceof Throw_ || $last->expr instanceof Exit_);

        return $isLeavingExpression || $last instanceof Return_ || $last instanceof Continue_ || $last instanceof Break_;
    }

    /**
     * Whether the condition holds only when the value is there.
     */
    private function isDefinedWhenTrue(Expr $condition): bool
    {
        return match (true) {
            $condition instanceof BooleanAnd => $this->isDefinedWhenTrue($condition->left) || $this->isDefinedWhenTrue($condition->right),
            $condition instanceof BooleanNot => $this->isDefinedWhenFalse($condition->expr),
            $condition instanceof BinaryOp => ($this->isPresenceTest)($condition),
            default => false,
        };
    }

    /**
     * Whether the condition fails only when the value is there.
     */
    private function isDefinedWhenFalse(Expr $condition): bool
    {
        return match (true) {
            $condition instanceof BooleanOr => $this->isDefinedWhenFalse($condition->left) || $this->isDefinedWhenFalse($condition->right),
            $condition instanceof BooleanNot => $this->isDefinedWhenTrue($condition->expr),
            $condition instanceof BinaryOp => ($this->isAbsenceTest)($condition),
            default => false,
        };
    }
}
