<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Else_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\CloningVisitor;
use PhpParser\NodeVisitorAbstract;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\GivenDataReader;
use Tests\Architecture\Support\ModelStepReader;
use Tests\Support\ScanCache\NodeIndex;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\ValueChangeReader;

/**
 * Puts the lines of a model's private method that sets columns back in the one method that calls it, and removes it. A step that
 * returns early, has variables of its own or is handed more than a plain value stays. Takes no arguments.
 */
final class PrivateStepInliner extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->inlineSteps(...), UnusedImportDropper::class];
    }

    /**
     * Inlines every private step that one method calls.
     */
    private function inlineSteps(CodebaseTree $tree): void
    {
        foreach ($tree->files(['private function']) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                $steps = GivenDataReader::isModel($class) ? ModelStepReader::stepsCalledOnce($class) : [];

                foreach ($steps as ['method' => $step, 'call' => $call]) {
                    if (self::isInlined($class, $step, $call)) {
                        $class->stmts = array_values(array_filter($class->stmts, static fn (Stmt $member): bool => $member !== $step));

                        $file->markChanged();
                    }
                }
            }
        }
    }

    /**
     * Puts the step's lines in place of its call; false when the call is left as it is.
     */
    private static function isInlined(Class_ $class, ClassMethod $step, MethodCall|StaticCall $call): bool
    {
        $values = self::canStandElsewhere($step) ? self::valuesByVariable($step, $call) : [];

        if ($values === []) {
            return false;
        }

        foreach (NodeIndex::findInstanceOf($class, Stmt::class) as $holder) {
            if (! self::holdsStatements($holder) || $holder->stmts === null) {
                continue;
            }

            foreach (array_values($holder->stmts) as $position => $statement) {
                if ($statement instanceof Expression && $statement->expr === $call) {
                    array_splice($holder->stmts, $position, 1, self::linesOf($step, $values));

                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Whether the node is of a kind that holds statements, such as a method or an if.
     *
     * @param  Node  $node
     *
     * @phpstan-assert-if-true ClassMethod|If_|Else_|Foreach_ $node
     *
     * @return bool
     */
    private static function holdsStatements(Node $node): bool
    {
        return $node instanceof ClassMethod || $node instanceof If_ || $node instanceof Else_ || $node instanceof Foreach_;
    }

    /**
     * Whether the step's lines mean the same in another method: no return, and no variable of its own.
     */
    private static function canStandElsewhere(ClassMethod $step): bool
    {
        $statements = $step->stmts ?? [];
        $sets = NodeIndex::findInstanceOf($statements, Assign::class);

        return NodeIndex::findInstanceOf($statements, Return_::class) === []
            && NodeIndex::findInstanceOf($statements, Foreach_::class) === []
            && ! array_any($sets, static fn (Assign $set): bool => $set->var instanceof Variable);
    }

    /**
     * What stands for each variable of the step at the call: the model for $this, and the argument for a parameter; empty
     * when an argument is missing or is no plain value.
     *
     * @param  ClassMethod  $step
     * @param  MethodCall|StaticCall  $call
     * @return array<string, Expr>
     */
    private static function valuesByVariable(ClassMethod $step, MethodCall|StaticCall $call): array
    {
        $values = ['this' => $call instanceof MethodCall ? $call->var : new Variable('this')];

        foreach ($step->params as $position => $parameter) {
            $argument = $call->args[$position] ?? null;

            $isUsable = $argument instanceof Arg
                && $argument->name === null
                && $parameter->var instanceof Variable
                && is_string($parameter->var->name)
                && self::isPlain($argument->value);

            if (! $isUsable) {
                return [];
            }

            if ($argument->value instanceof PropertyFetch) {
                $loops = NodeIndex::find($step->stmts ?? [], static fn (Node $node): bool => $node instanceof Stmt\While_ || $node instanceof Stmt\Do_ || $node instanceof Stmt\For_
                    || $node instanceof Foreach_);

                if ($loops !== []) {
                    return [];
                }

                $reads = NodeIndex::find($step->stmts ?? [], static fn (Node $node): bool => $node instanceof Variable && $node->name === $parameter->var->name);

                foreach ($reads as $read) {
                    if (ValueChangeReader::changesBetween($step, $argument->value, $step->getStartFilePos(), $read->getStartFilePos())) {
                        return [];
                    }
                }
            }

            $values[$parameter->var->name] = $argument->value;
        }

        return $values;
    }

    /**
     * Whether the value can stand in more than one place: a variable, a property of one, or a fixed value.
     */
    private static function isPlain(Expr $value): bool
    {
        $isProperty = $value instanceof PropertyFetch && $value->var instanceof Variable;

        return $isProperty || $value instanceof Variable || $value instanceof Scalar;
    }

    /**
     * The step's lines as the caller writes them.
     *
     * @param  ClassMethod  $step
     * @param  array<string, Expr>  $values
     * @return list<Stmt>
     */
    private static function linesOf(ClassMethod $step, array $values): array
    {
        $visitor = new class($values) extends NodeVisitorAbstract
        {
            /**
             * @param  array<string, Expr>  $values
             */
            public function __construct(private readonly array $values) {}

            /**
             * The value that stands for a variable of the step; any other node as it is.
             */
            #[Override]
            public function leaveNode(Node $node): Node|null
            {
                if ($node instanceof Variable && is_string($node->name)) {
                    return $this->values[$node->name] ?? null;
                }

                return null;
            }
        };

        $copies = new NodeTraverser(new CloningVisitor())->traverse($step->stmts ?? []);

        /**
         * @var list<Stmt> $lines the visitor only replaces variables, so every line stays a statement
         */
        $lines = array_values(new NodeTraverser($visitor)->traverse($copies));

        return $lines;
    }

    // ----------[ Tests ]----------

    /**
     * The lines of every step stand where it was called, and the steps are gone.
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
                        'The lines of a private step go back into the one method that calls it.',
                        new PrivateStepInliner(),
                        ['tests/Fixtures/RefactorTools/PrivateSteps/Cupboard.php'],
                    ),
                ];
            }
        };
    }
}
