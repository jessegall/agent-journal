<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Override;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\PrettyPrinter\Standard;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * @extends CodeValidator<int>
 */
final readonly class NullableOptionScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return self::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Ternary::class) as $choice) {
            if (self::makesOption($choice->cond, $choice->if, $choice->else)) {
                $findings[] = $choice->getStartLine();
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, If_::class) as $choice) {
            $selected = self::returned($choice->stmts);
            $other = self::otherwise($choice);

            if (self::makesOption($choice->cond, $selected, $other)) {
                $findings[] = $choice->getStartLine();
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * @param  Expr  $condition
     * @param  Expr|null  $selected
     * @param  Expr|null  $other
     * @return bool
     */
    private static function makesOption(Expr $condition, Expr|null $selected = null, Expr|null $other = null): bool
    {
        if (self::isNone($selected)) {
            return self::hasCheckedValue($condition, $other, true);
        }

        return self::isNone($other) && self::hasCheckedValue($condition, $selected, false);
    }

    /**
     * @param  Expr|null  $expression
     * @return bool
     */
    private static function isNone(Expr|null $expression = null): bool
    {
        return $expression instanceof StaticCall && self::callsFactory($expression, None::class);
    }

    /**
     * @param  Expr  $condition
     * @param  Expr|null  $expression
     * @param  bool  $isNull
     * @return bool
     */
    private static function hasCheckedValue(Expr $condition, Expr|null $expression, bool $isNull): bool
    {
        if (! self::isSome($expression)) {
            return false;
        }

        $value = $expression->getArgs()[0]->value;

        return self::validatesNull($condition, new Standard()->prettyPrintExpr($value), $isNull);
    }

    /**
     * @phpstan-assert-if-true StaticCall|New_ $expression
     */
    private static function isSome(Expr|null $expression = null): bool
    {
        $isFactory = $expression instanceof StaticCall && self::callsFactory($expression, Some::class);

        $isConstructor = $expression instanceof New_
            && $expression->class instanceof Name
            && $expression->class->toString() === Some::class;

        return ($isFactory || $isConstructor) && ! $expression->isPartialFunctionApplication()
            && count($expression->getArgs()) === 1;
    }

    /**
     * @param  StaticCall  $expression
     * @param  string  $class
     * @return bool
     */
    private static function callsFactory(StaticCall $expression, string $class): bool
    {
        return $expression->class instanceof Name && $expression->class->toString() === $class
            && $expression->name instanceof Identifier && $expression->name->toLowerString() === 'create'
            && ! $expression->isPartialFunctionApplication();
    }

    /**
     * @param  Expr  $condition
     * @param  string  $value
     * @param  bool  $isNull
     * @return bool
     */
    private static function validatesNull(Expr $condition, string $value, bool $isNull): bool
    {
        if (($isNull && $condition instanceof BinaryOp\BooleanOr)
            || (! $isNull && $condition instanceof BinaryOp\BooleanAnd)) {
            return self::validatesNull($condition->left, $value, $isNull)
                || self::validatesNull($condition->right, $value, $isNull);
        }

        if (($isNull && $condition instanceof BinaryOp\Identical)
            || (! $isNull && $condition instanceof BinaryOp\NotIdentical)) {
            return (self::isNull($condition->left) && new Standard()->prettyPrintExpr($condition->right) === $value)
                || (self::isNull($condition->right) && new Standard()->prettyPrintExpr($condition->left) === $value);
        }

        return false;
    }

    /**
     * @param  Expr  $expression
     * @return bool
     */
    private static function isNull(Expr $expression): bool
    {
        return $expression instanceof ConstFetch && $expression->name->toLowerString() === 'null';
    }

    /**
     * @param  array<Stmt>  $statements
     */
    private static function returned(array $statements): Expr|null
    {
        $statement = reset($statements);

        if (count($statements) === 1 && $statement instanceof Return_) {
            return $statement->expr;
        }

        return null;
    }

    /**
     * @param  If_  $choice
     * @return Expr|null
     */
    private static function otherwise(If_ $choice): Expr|null
    {
        if ($choice->elseifs !== []) {
            return null;
        }

        if ($choice->else !== null) {
            return self::returned($choice->else->stmts);
        }

        $parent = $choice->getAttribute('parent');
        $statements = array_values($parent->stmts ?? []);
        $position = array_search($choice, $statements, true);
        $next = $position === false ? null : ($statements[$position + 1] ?? null);

        if ($next instanceof Return_) {
            return $next->expr;
        }

        return null;
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                    new FixtureCase('null conditionals for the same value are found', ['tests/Fixtures/NamedSteps/Options.php'], [
                        13,
                        18,
                        27,
                    ]),
                ];
            }
        };
    }
}
