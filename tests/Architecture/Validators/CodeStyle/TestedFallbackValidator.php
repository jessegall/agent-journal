<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp\Coalesce;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\TestedFallbackRemover;

/**
 * A value made with a fallback (getOrElse(x) or ?? x) that the next statement compares with that same fallback only
 * to throw or return: written once, it is getOrThrow(...) or ?? throw. Each fault is "line<TAB>$variable".
 *
 * @extends CodeValidator<string>
 */
final readonly class TestedFallbackValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'tested-fallback:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, FunctionLike::class) as $function) {
            $statements = $function->getStmts() ?? [];

            foreach (self::testedFallbacksIn($statements) as $position => $name) {
                $faults[] = "{$statements[$position]->getStartLine()}\t\${$name}";
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Say the fallback once: getOrThrow(...) or ?? throw, or a map that ends in the return. Fix the throwing '
            .'ones with php tools/refactor tested-fallbacks --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new TestedFallbackRemover();
    }

    /**
     * Each value made with a fallback that the next statement tests away, by the position of the statement that makes it.
     *
     * @param  array<Stmt>  $statements
     * @return array<int, string>
     */
    public static function testedFallbacksIn(array $statements): array
    {
        $found = [];

        foreach (array_values($statements) as $position => $statement) {
            $next = $statements[$position + 1] ?? null;
            $made = self::fallbackOf($statement);

            if ($made === null || ! $next instanceof If_) {
                continue;
            }

            [$name, $fallback] = $made;

            if (self::testsAway($next, $name, $fallback)) {
                $found[$position] = $name;
            }
        }

        return $found;
    }

    /**
     * The exception the test throws, when its body only throws; none when it returns.
     */
    public static function thrownBy(If_ $test): Expr|null
    {
        $only = $test->stmts[0];
        $throw = $only instanceof Expression ? $only->expr : null;

        if ($throw instanceof Throw_) {
            return $throw->expr;
        }

        return null;
    }

    /**
     * The variable a statement makes with a fallback and that fallback; none for any other statement.
     *
     * @param  Stmt  $statement
     * @return array{0: string, 1: Expr}|null
     */
    private static function fallbackOf(Stmt $statement): array|null
    {
        $assign = $statement instanceof Expression ? $statement->expr : null;
        $isAssign = $assign instanceof Assign && $assign->var instanceof Variable && is_string($assign->var->name);

        if (! $isAssign) {
            return null;
        }

        $value = $assign->expr;

        $isGetOrElse = $value instanceof MethodCall
            && $value->name instanceof Identifier
            && $value->name->name === 'getOrElse'
            && count($value->getArgs()) === 1;

        return match (true) {
            $isGetOrElse => [
                $assign->var->name,
                $value->getArgs()[0]->value,
            ],
            $value instanceof Coalesce => [
                $assign->var->name,
                $value->right,
            ],
            default => null,
        };
    }

    /**
     * Whether the test compares the variable with the fallback and only throws or returns.
     */
    private static function testsAway(If_ $test, string $name, Expr $fallback): bool
    {
        $condition = $test->cond;
        $isPlain = $test->elseifs === [] && $test->else === null && count($test->stmts) === 1;
        $only = $isPlain ? $test->stmts[0] : null;
        $endsThere = $only instanceof Return_ || ($only instanceof Expression && $only->expr instanceof Throw_);

        if (! $endsThere || ! $condition instanceof Identical) {
            return false;
        }

        $isVariableLeft = self::isVariable($condition->left, $name) && self::isSameValue($condition->right, $fallback);
        $isVariableRight = self::isVariable($condition->right, $name) && self::isSameValue($condition->left, $fallback);

        return $isVariableLeft || $isVariableRight;
    }

    /**
     * Whether the node is the named variable.
     */
    private static function isVariable(Node $node, string $name): bool
    {
        return $node instanceof Variable && $node->name === $name;
    }

    /**
     * Whether two literal values are the same: a string, a number, a constant such as null, or an empty list.
     */
    private static function isSameValue(Expr $one, Expr $other): bool
    {
        return match (true) {
            $one instanceof String_ && $other instanceof String_ => $one->value === $other->value,
            $one instanceof Int_ && $other instanceof Int_ => $one->value === $other->value,
            $one instanceof ConstFetch && $other instanceof ConstFetch => $one->name->toLowerString() === $other->name->toLowerString(),
            $one instanceof Array_ && $other instanceof Array_ => $one->items === [] && $other->items === [],
            default => false,
        };
    }

    // ----------[ Tests ]----------

    /**
     * A fallback tested away in the next statement is found.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a fallback the next if throws or returns on is found; a use between, or an if doing more, is not',
                        [
                            'tests/Fixtures/TestedFallbacks',
                        ],
                        [
                            "14\t\$text",
                            "25\t\$text",
                            "36\t\$text",
                        ],
                        leftAfterTool: [
                            "28\t\$text",
                        ],
                    ),
                ];
            }
        };
    }
}
