<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp\BooleanAnd;
use PhpParser\Node\Expr\BinaryOp\BooleanOr;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Clone_;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\NameStart;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\LocalInliner;

/**
 * A local written in place: one only the next return or yield hands on, enum comparisons the next condition joins, or a
 * call with plain arguments the next statement passes to a call over several lines. A commented statement and a record
 * read keep their line. Each fault is "line<TAB>$variable".
 *
 * @extends CodeValidator<string>
 */
final readonly class InlineLocalValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    private const int WIDEST_LINE = 120;

    /**
     * The methods that read one record: the finds of a query, and the record of a request.
     */
    private const array RECORD_READ_STARTS = ['find', 'first', 'option'];

    private const string RECORD_READ = 'record';

    private const array COMPARISON_METHODS = ['is', 'isNot', 'isOneOf', 'isNotOneOf'];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'inline-local:6';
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

            foreach (self::inlinedLocalsIn($function, $file->code) as $position => $name) {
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
        return 'Write the value in the return, yield or call argument that hands it on. Fix them all with php tools/refactor '
            .'inline-locals --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new LocalInliner();
    }

    /**
     * The locals of the function's own statements that only the next return or yield uses, by the position of the
     * statement that sets each; the file's code is read to see whether the value fits on the line it moves to.
     *
     * @param  FunctionLike  $function
     * @param  string  $code
     * @return array<int, string>
     */
    public static function inlinedLocalsIn(FunctionLike $function, string $code): array
    {
        $statements = $function->getStmts() ?? [];
        $found = [];

        foreach ($statements as $position => $statement) {
            $next = $statements[$position + 1] ?? null;

            if ($next === null) {
                break;
            }

            $assign = self::assignOf($statement);
            $variable = $assign?->var;
            $name = $variable instanceof Variable && is_string($variable->name) ? $variable->name : null;
            $target = $name === null ? $next : self::spreadTargetOf($statements, $position, $name);
            $isArgument = $name !== null && self::isSpreadArgument($target, $name, $assign->expr);
            $subject = $isArgument ? $target : $next;
            $joinsCondition = $name !== null && self::joinsCondition($next, $name, $assign->expr);
            $isHandedOn = $joinsCondition || $isArgument || ($name !== null && self::handsOn($next, $name, $assign->expr));
            $isUsedOnce = $isHandedOn && self::usesOf($statements, $name) === 2 && self::usesOf([$subject], $name) === 1;

            $isUncommented = $statement->getComments() === [] && $subject->getComments() === [] && $next->getComments() === [];

            if (! $isUsedOnce || ! $isUncommented || self::isCalledLater($subject, $name, $assign->expr)) {
                continue;
            }

            $fits = $joinsCondition || ($isArgument ? self::fitsArgument($subject, $assign->expr, $name, $code) : self::fitsIn($next, $assign->expr, $name, $code));

            if (! self::readsRecord($assign->expr) && $fits) {
                $found[$position] = $name;
            }
        }

        return $found;
    }

    /**
     * Whether the value is a call whose local a closure reads, so that in its place it would run later and more than once.
     */
    private static function isCalledLater(Stmt $subject, string $name, Expr $value): bool
    {
        if (NodeIndex::findInstanceOf([$value], CallLike::class) === []) {
            return false;
        }

        $closures = [
            ...NodeIndex::findInstanceOf([$subject], Expr\Closure::class),
            ...NodeIndex::findInstanceOf([$subject], Expr\ArrowFunction::class),
        ];

        return array_any($closures, static fn (Expr $closure): bool => self::usesOf([$closure], $name) > 0);
    }

    /**
     * The value the return or yield statement hands on; none for another statement.
     */
    public static function handedBy(Stmt $statement): Expr|null
    {
        if ($statement instanceof Return_) {
            return $statement->expr;
        }

        $expression = $statement instanceof Expression ? $statement->expr : null;
        $yield = $expression instanceof Assign ? $expression->expr : $expression;

        if ($yield instanceof Yield_) {
            return $yield->value;
        }

        return null;
    }

    /**
     * The statement the local is used in, past the locals after it that hold calls with plain arguments and that only this
     * statement uses as well: those move into it the same way. A local after it that stays where it is keeps this one too,
     * as the two would run in another order.
     *
     * @param  array<int, Stmt>  $statements
     * @param  int  $position
     * @param  string  $name
     * @return Stmt
     */
    private static function spreadTargetOf(array $statements, int $position, string $name): Stmt
    {
        $next = $statements[$position + 1];
        $passed = [];

        for ($index = $position + 1; isset($statements[$index]); $index++) {
            $target = $statements[$index];
            $assign = self::assignOf($target);
            $isLocalOfCall = $assign !== null && InlineArgumentScan::isPlainCall($assign->expr) && self::usesOf([$target], $name) === 0;

            if (! $isLocalOfCall || ! isset($statements[$index + 1])) {
                $usesPassed = array_all($passed, static fn (string $local): bool => self::usesOf([$target], $local) === 1);

                if ($usesPassed) {
                    return $target;
                }

                return $next;
            }

            $passed[] = self::assignedNameOf($assign);
        }

        return $next;
    }

    /**
     * Whether the value is a call with plain arguments on one line, and the next statement passes the variable as an
     * argument of a call whose arguments run over several lines: it is written in place there. A statement with a closure,
     * a branch or a loop keeps its local, as the value would run later, never or more than once.
     */
    private static function isSpreadArgument(Stmt $next, string $name, Expr $value): bool
    {
        // A branch and a loop hold statements of their own.
        if (isset($next->stmts)) {
            return false;
        }

        $isPlain = InlineArgumentScan::isPlainCall($value) && $value->getStartLine() === $value->getEndLine();

        $hasClosure = NodeIndex::findInstanceOf([$next], Expr\Closure::class) !== []
            || NodeIndex::findInstanceOf([$next], Expr\ArrowFunction::class) !== [];

        if (! $isPlain || $hasClosure) {
            return false;
        }

        foreach (NodeIndex::findInstanceOf([$next], CallLike::class) as $call) {
            $isSpread = ! $call->isPartialFunctionApplication() && InlineArgumentScan::spreadsArguments($call);

            if ($isSpread && array_any($call->getArgs(), static fn (Arg $argument): bool => self::isVariable($argument->value, $name))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the value written in the place of the variable keeps the line of the argument within the widest line.
     */
    private static function fitsArgument(Stmt $next, Expr $value, string $name, string $code): bool
    {
        $use = NodeIndex::findFirst($next, self::isVariable(?, $name));

        if ($use === null) {
            return false;
        }

        $lines = explode("\n", $code);
        $lineWidth = strlen($lines[$use->getStartLine() - 1] ?? '');
        $valueText = substr($code, $value->getStartFilePos(), $value->getEndFilePos() - $value->getStartFilePos() + 1);

        return $lineWidth - strlen($name) - 1 + strlen($valueText) <= self::WIDEST_LINE;
    }

    /**
     * Whether the value is a plain one, and written in place keeps the statement's first line within the widest line:
     * an array may run over several lines, any other value stands on one.
     */
    private static function fitsIn(Stmt $next, Expr $value, string $name, string $code): bool
    {
        $isPlain = self::isPlainValue($value);
        $isOneLine = $value->getStartLine() === $value->getEndLine();

        if (! $isPlain || (! $isOneLine && ! $value instanceof Array_)) {
            return false;
        }

        $lines = explode("\n", $code);
        $lineWidth = strlen($lines[$next->getStartLine() - 1] ?? '');
        $valueText = substr($code, $value->getStartFilePos(), $value->getEndFilePos() - $value->getStartFilePos() + 1);
        $firstLine = explode("\n", $valueText)[0];
        $width = $lineWidth - strlen($name) - 1 + strlen($firstLine);

        return $width <= self::WIDEST_LINE;
    }

    /**
     * Whether the value is a plain one to write in place: a list, a new object, a call, a read or a constant; never an
     * operation or a condition.
     */
    private static function isPlainValue(Expr $value): bool
    {
        return $value instanceof Array_
            || $value instanceof New_
            || $value instanceof MethodCall
            || $value instanceof NullsafeMethodCall
            || $value instanceof StaticCall
            || $value instanceof FuncCall
            || $value instanceof PropertyFetch
            || $value instanceof NullsafePropertyFetch
            || $value instanceof StaticPropertyFetch
            || $value instanceof ClassConstFetch
            || $value instanceof ConstFetch
            || $value instanceof Variable
            || $value instanceof Scalar;
    }

    /**
     * Whether the value reads a record, such as find(), findOrFail(), first() or option(): a call on a record read in the
     * same expression is refused elsewhere, so such a value keeps its own line.
     */
    private static function readsRecord(Expr $value): bool
    {
        $calls = NodeIndex::find($value, self::isRecordRead(?));

        return $calls !== [];
    }

    /**
     * Whether the node calls a read of one record.
     */
    private static function isRecordRead(Node $node): bool
    {
        $isCall = ($node instanceof MethodCall || $node instanceof StaticCall) && $node->name instanceof Identifier;

        return $isCall && self::readsRecordByName($node->name->name);
    }

    private static function readsRecordByName(string $name): bool
    {
        return NameStart::isAnyOf($name, self::RECORD_READ_STARTS) || $name === self::RECORD_READ;
    }

    /**
     * The name of the variable the assignment sets.
     */
    private static function assignedNameOf(Assign $assign): string
    {
        if ($assign->var instanceof Variable && is_string($assign->var->name)) {
            return $assign->var->name;
        }

        return '$';
    }

    /**
     * The assignment of a value to a plain variable a statement makes; none for any other statement.
     *
     * @param  Stmt  $statement
     * @return Assign|null
     */
    private static function assignOf(Stmt $statement): Assign|null
    {
        $assign = $statement instanceof Expression ? $statement->expr : null;

        if ($assign instanceof Assign && $assign->var instanceof Variable) {
            return $assign;
        }

        return null;
    }

    /**
     * Whether the statement hands the variable on: as its value, as the start of its chain, or, for an array, as an
     * argument of the call it hands on.
     */
    private static function handsOn(Stmt $statement, string $name, Expr $value): bool
    {
        $handed = self::handedBy($statement);

        if ($handed === null) {
            return false;
        }

        $isChainStart = self::isVariable(self::chainStartOf($handed), $name) && self::canStartChain($handed, $name, $value);
        $arguments = $handed instanceof CallLike && ! $handed->isPartialFunctionApplication() ? $handed->getArgs() : [];

        $isArrayArgument = $value instanceof Array_
            && array_any($arguments, self::takesValueOf(?, ?, $handed, $name));

        return $isChainStart || $isArrayArgument;
    }

    /**
     * Whether the argument is the variable and takes its value: never one the call spreads, nor one its method writes to.
     */
    private static function takesValueOf(Arg $argument, int $position, Expr $call, string $name): bool
    {
        if ($argument->unpack || ! self::isVariable($argument->value, $name)) {
            return false;
        }

        return ! self::writesTo($call, $position);
    }

    /**
     * Whether the call is of a method of its own class that takes the argument at the position by reference.
     */
    private static function writesTo(Expr $call, int $position): bool
    {
        $class = $call->getAttribute('parent');

        while ($class instanceof Node && ! $class instanceof ClassLike) {
            $class = $class->getAttribute('parent');
        }

        $isMethodCall = ($call instanceof MethodCall || $call instanceof StaticCall) && $call->name instanceof Identifier;
        $method = $class instanceof ClassLike && $isMethodCall ? $class->getMethod($call->name->name) : null;

        return $method?->params[$position]->byRef ?? false;
    }

    /**
     * Whether the value can stand where the variable is: a clone at the start of a longer chain would need brackets the
     * printer does not write.
     */
    private static function canStartChain(Expr $handed, string $name, Expr $value): bool
    {
        return self::isVariable($handed, $name) || ! self::isClone($value);
    }

    /**
     * Whether the value is a clone, written as clone $value or clone($value, [...]).
     */
    private static function isClone(Expr $value): bool
    {
        $isCloneCall = $value instanceof FuncCall && $value->name instanceof Name && $value->name->toLowerString() === 'clone';

        return $value instanceof Clone_ || $isCloneCall;
    }

    /**
     * Whether the value is an enum comparison that the next return or if condition uses as an operand.
     */
    private static function joinsCondition(Stmt $statement, string $name, Expr $value): bool
    {
        if (! self::isComparison($value)) {
            return false;
        }

        $condition = $statement instanceof If_ ? $statement->cond : self::handedBy($statement);

        return $condition !== null && self::isOperandOf($condition, $name);
    }

    /**
     * Whether the value is an enum comparison, or comparisons joined with &&, || or !.
     */
    public static function isComparison(Expr $value): bool
    {
        if ($value instanceof BooleanNot) {
            return self::isComparison($value->expr);
        }

        if ($value instanceof BooleanAnd || $value instanceof BooleanOr) {
            return self::isComparison($value->left) && self::isComparison($value->right);
        }

        return $value instanceof MethodCall
            && $value->name instanceof Identifier
            && in_array($value->name->name, self::COMPARISON_METHODS, true);
    }

    /**
     * Whether the variable stands in the condition as an operand of &&, || or !.
     */
    private static function isOperandOf(Expr $condition, string $name): bool
    {
        if ($condition instanceof BooleanNot) {
            return self::isVariable($condition->expr, $name) || self::isOperandOf($condition->expr, $name);
        }

        if ($condition instanceof BooleanAnd || $condition instanceof BooleanOr) {
            $isSide = self::isVariable($condition->left, $name) || self::isVariable($condition->right, $name);

            return $isSide || self::isOperandOf($condition->left, $name) || self::isOperandOf($condition->right, $name);
        }

        return false;
    }

    /**
     * The expression a chain of calls and property reads starts from; the expression itself when it is no chain.
     */
    private static function chainStartOf(Expr $expression): Expr
    {
        $isLink = $expression instanceof MethodCall
            || $expression instanceof NullsafeMethodCall
            || $expression instanceof PropertyFetch
            || $expression instanceof NullsafePropertyFetch;

        if ($isLink) {
            return self::chainStartOf($expression->var);
        }

        return $expression;
    }

    /**
     * Whether the node is the named variable.
     */
    private static function isVariable(Node $node, string $name): bool
    {
        return $node instanceof Variable && $node->name === $name;
    }

    /**
     * How often the variable appears in the statements.
     *
     * @param  array<Node>  $statements
     * @param  string  $name
     * @return int
     */
    private static function usesOf(array $statements, string $name): int
    {
        $uses = NodeIndex::findOfTypes($statements, [Variable::class], self::isVariable(?, $name));

        return count($uses);
    }

    // ----------[ Tests ]----------

    /**
     * A local only the next return or yield hands on is found.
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
                        'a local the next return or yield hands on, and an enum comparison the next condition joins, is found; '
                            .'a call with plain arguments the next call over several lines takes as an argument is found too; one passed as a plain argument, used twice, not handed on next, one before a local that stays, a call that works something out or another value is not',
                        ['tests/Fixtures/InlineLocals'],
                        [
                            "13\t\$labels",
                            "23\t\$titles",
                            "32\t\$found",
                            "66\t\$isDark",
                            "73\t\$isPale",
                            "89\t\$isEither",
                            "96\t\$label",
                            "116\t\$label",
                            "117\t\$other",
                        ],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
