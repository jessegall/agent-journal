<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\NamedIfScan;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what SingleUseIfConditionTest finds: a variable that holds one condition and is read only by the if right
 * below it goes, and the if holds the condition itself (`$isLink = is_link($path); if ($isLink)` becomes
 * `if (is_link($path))`).
 *
 * @phpstan-type BranchStatement Stmt\If_|Stmt\ElseIf_|Stmt\Else_|Stmt\Case_|Stmt\Block
 * @phpstan-type LoopStatement Stmt\Foreach_|Stmt\For_|Stmt\While_|Stmt\Do_
 * @phpstan-type TryStatement Stmt\TryCatch|Stmt\Catch_|Stmt\Finally_
 * @phpstan-type BlockStatement BranchStatement|LoopStatement|TryStatement
 * @phpstan-type StatementHolder Stmt\ClassMethod|Stmt\Function_|Expr\Closure|BlockStatement
 */
final class IfConditionInliner extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->fold(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function fold(CodebaseTree $tree): void
    {
        foreach ($tree->nodesOf(FunctionLike::class, 'if (', self::hasStatements(...)) as [$file, $function]) {
            foreach (self::holdersIn($file, $function) as $holder) {
                self::foldIn($file, $function, $holder);
            }
        }
    }

    /**
     * @param  FunctionLike  $function
     * @return bool
     */
    private static function hasStatements(FunctionLike $function): bool
    {
        return $function->getStmts() !== null;
    }

    /**
     * The function, when its body is a list of statements, and every statement of it that holds a list of statements.
     *
     * @param  TreeFile  $file
     * @param  FunctionLike  $function
     * @return list<StatementHolder>
     */
    private static function holdersIn(TreeFile $file, FunctionLike $function): array
    {
        $holders = [];

        if ($function instanceof Stmt\ClassMethod || $function instanceof Stmt\Function_ || $function instanceof Expr\Closure) {
            $holders[] = $function;
        }

        foreach ($file->nodesOf(Stmt::class) as $statement) {
            if (self::holdsStatements($statement) && self::isInside($statement, $function)) {
                $holders[] = $statement;
            }
        }

        return $holders;
    }

    /**
     * @param  Node  $node
     * @return bool
     *
     * @phpstan-assert-if-true BlockStatement $node
     */
    private static function holdsStatements(Node $node): bool
    {
        return $node instanceof Stmt\If_ || $node instanceof Stmt\ElseIf_ || $node instanceof Stmt\Else_
            || $node instanceof Stmt\Foreach_ || $node instanceof Stmt\For_ || $node instanceof Stmt\While_
            || $node instanceof Stmt\Do_ || $node instanceof Stmt\TryCatch || $node instanceof Stmt\Catch_
            || $node instanceof Stmt\Finally_ || $node instanceof Stmt\Case_ || $node instanceof Stmt\Block;
    }

    /**
     * @param  Node  $node
     * @param  FunctionLike  $function
     * @return bool
     */
    private static function isInside(Node $node, FunctionLike $function): bool
    {
        $parent = $node->getAttribute('parent');

        while ($parent instanceof Node && ! $parent instanceof FunctionLike) {
            $parent = $parent->getAttribute('parent');
        }

        return $parent === $function;
    }

    /**
     * Folds each assignment the if right below it alone reads, in the holder's own statements.
     *
     * @param  TreeFile  $file
     * @param  FunctionLike  $function
     * @param  StatementHolder  $holder
     * @return void
     */
    private static function foldIn(TreeFile $file, FunctionLike $function, Node $holder): void
    {
        $statements = $holder->stmts ?? [];
        $kept = [];
        $changed = false;

        foreach (array_values($statements) as $index => $statement) {
            $next = $statements[$index + 1] ?? null;
            $folded = $next instanceof Stmt\If_ ? self::foldedCondition($function, $statement, $next) : null;

            if ($folded === null) {
                $kept[] = $statement;

                continue;
            }

            $next->cond = $folded;

            $changed = true;
        }

        if (! $changed) {
            return;
        }

        $holder->stmts = $kept;

        $file->markChanged();
    }

    /**
     * The condition the if holds in place of the variable, or none when the assignment cannot fold into it.
     */
    private static function foldedCondition(FunctionLike $function, Node $statement, Stmt\If_ $if): Expr|null
    {
        $assignment = $statement instanceof Stmt\Expression ? $statement->expr : null;

        if (! $assignment instanceof Expr\Assign || $statement->getComments() !== []) {
            return null;
        }

        $variable = $assignment->var;
        $question = $assignment->expr;
        $isNamed = $variable instanceof Expr\Variable && is_string($variable->name);

        if (! $isNamed || $question instanceof Expr\Variable || ! self::isSingleCondition($question)) {
            return null;
        }

        $isNegated = $if->cond instanceof Expr\BooleanNot;
        $read = $isNegated ? $if->cond->expr : $if->cond;
        $readsVariable = $read instanceof Expr\Variable && $read->name === $variable->name;

        if (! $readsVariable || self::usesOf($function, $variable->name) !== 2) {
            return null;
        }

        if ($isNegated) {
            return self::negated($question);
        }

        return $question;
    }

    /**
     * The condition negated as an if writes it: an already negated one loses its negation, a call takes one; anything
     * else would need brackets and stays as it is.
     */
    private static function negated(Expr $question): Expr|null
    {
        if ($question instanceof Expr\BooleanNot) {
            return $question->expr;
        }

        $isCall = $question instanceof Expr\FuncCall || $question instanceof Expr\MethodCall
            || $question instanceof Expr\NullsafeMethodCall || $question instanceof Expr\StaticCall;

        if ($isCall) {
            return new Expr\BooleanNot($question);
        }

        return null;
    }

    /**
     * A named question with at most one call, no closure and no call of a closure in it, as the rule allows.
     */
    private static function isSingleCondition(Expr $question): bool
    {
        if (! NamedIfScan::isNamedQuestion($question)) {
            return false;
        }

        $calls = TreeFile::findIn($question, self::isCallOrClosure(...));

        return count($calls) <= 1 && ! array_any($calls, self::isClosureOrItsCall(...));
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isCallOrClosure(Node $node): bool
    {
        return $node instanceof Expr\FuncCall || $node instanceof Expr\MethodCall
            || $node instanceof Expr\NullsafeMethodCall || $node instanceof Expr\StaticCall
            || $node instanceof Expr\New_ || $node instanceof Expr\Closure || $node instanceof Expr\ArrowFunction;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isClosureOrItsCall(Node $node): bool
    {
        $isClosureCall = $node instanceof Expr\FuncCall && ! $node->name instanceof Node\Name;

        return $isClosureCall || $node instanceof Expr\Closure || $node instanceof Expr\ArrowFunction;
    }

    /**
     * @param  FunctionLike  $function
     * @param  string  $name
     * @return int
     */
    private static function usesOf(FunctionLike $function, string $name): int
    {
        $isUse = static fn (Node $node): bool => $node instanceof Expr\Variable && $node->name === $name;

        return count(TreeFile::findIn($function->getStmts() ?? [], $isUse));
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a class with four methods: a variable read once by the if below it folds into it, also negated, while
     * a variable read again and a joined condition stay; nothing is written.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'a variable read once by the if below it folds into it, also negated, while a variable read again and a joined condition stay',
                        new IfConditionInliner(),
                        [
                            'tests/Fixtures/RefactorTools/InlineIfConditions/Gate.php',
                        ],
                    ),
                ];
            }
        };
    }
}
