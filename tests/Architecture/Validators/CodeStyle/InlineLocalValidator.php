<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\ClassConstFetch;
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
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\LocalInliner;

/**
 * A local only the next return or yield hands on (as its value, the start of its chain, or an array argument), written
 * in place as one step. A commented statement and a record read keep their line. Each fault is "line<TAB>$variable".
 *
 * @extends CodeValidator<string>
 */
final readonly class InlineLocalValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    private const int WIDEST_LINE = 120;

    private const string RECORD_READ = '/^(find|first|option)/';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'inline-local:1';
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
        return 'Write the value in the return or yield that hands it on. Fix them all with php tools/refactor '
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
            $isHandedOn = $name !== null && self::handsOn($next, $name, $assign->expr);
            $isUsedOnce = $isHandedOn && self::usesOf($statements, $name) === 2 && self::usesOf([$next], $name) === 1;

            $isUncommented = $statement->getComments() === [] && $next->getComments() === [];

            if ($isUsedOnce && $isUncommented && ! self::readsRecord($assign->expr) && self::fitsIn($next, $assign->expr, $name, $code)) {
                $found[$position] = $name;
            }
        }

        return $found;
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

        return $yield instanceof Yield_ ? $yield->value : null;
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
        $calls = NodeIndex::find($value, static fn (Node $node): bool => self::isRecordRead($node));

        return $calls !== [];
    }

    /**
     * Whether the node calls a read of one record.
     */
    private static function isRecordRead(Node $node): bool
    {
        $isCall = ($node instanceof MethodCall || $node instanceof StaticCall) && $node->name instanceof Identifier;

        return $isCall && self::regexMatch(self::RECORD_READ, $node->name->name) === 1;
    }

    /**
     * The assignment of a value to a plain variable a statement makes; none for any other statement.
     *
     * @return Assign|null
     */
    private static function assignOf(Stmt $statement): Assign|null
    {
        $assign = $statement instanceof Expression ? $statement->expr : null;

        return $assign instanceof Assign && $assign->var instanceof Variable ? $assign : null;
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

        $isChainStart = self::isVariable(self::chainStartOf($handed), $name);
        $arguments = $handed instanceof CallLike && ! $handed->isFirstClassCallable() ? $handed->getArgs() : [];

        $isArrayArgument = $value instanceof Array_
            && array_any($arguments, static fn (Arg $argument): bool => self::isVariable($argument->value, $name));

        return $isChainStart || $isArrayArgument;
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

        return $isLink ? self::chainStartOf($expression->var) : $expression;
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
     * @return int
     */
    private static function usesOf(array $statements, string $name): int
    {
        $uses = NodeIndex::find($statements, static fn (Node $node): bool => self::isVariable($node, $name));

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
                        'a local the next return or yield hands on is found; one passed as a plain argument, used twice or '
                            .'not handed on next is not',
                        [
                            'tests/Fixtures/InlineLocals',
                        ],
                        [
                            "13\t\$labels",
                            "23\t\$titles",
                            "32\t\$found",
                        ],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
