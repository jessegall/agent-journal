<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\InterpolatedString;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Tools\CodeStyle\ArgumentHoister;

/**
 * The arguments of a file's calls that work something out inline, and the objects built with new for a returned or
 * yielded call that take more than two arguments on one line. An exception factory's message for new self() passes.
 *
 * @extends ArchitectureValidator<array{line: int, fault: string}>
 */
final readonly class InlineArgumentScan extends ArchitectureValidator
{
    private const int BUILT_STRING_VALUE_MINIMUM = 2;

    private const int UNWRAPPED_ARGUMENT_LIMIT = 2;

    private const string UNWRAPPED_NEW = 'a new with more than two arguments in a returned or yielded call: wrap one '
        .'argument per line with php tools/refactor break-long-calls --apply';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'inline-arguments-3';
    }

    public function collect(ParsedFile $file): array
    {
        $inlineArgumentsIn = self::inlineArgumentsIn($file->statements);
        $hoistable = array_map(
            fn (array $found) => ['line' => $found['argument']->value->getStartLine(), 'fault' => $found['fault']],
            $inlineArgumentsIn,
        );

        $results = [...$hoistable, ...self::unwrappedNewsIn($file->statements)];
        usort($results, fn (array $first, array $second) => $first['line'] <=> $second['line']);

        return $results;
    }

    /**
     * Every object built with new and more than two arguments, passed to a returned or yielded call, whose arguments do
     * not stand one per line. Wrapping, not a variable, fixes it, so the argument hoister never sees these.
     *
     * @param  array<Node>  $statements
     * @return list<array{line: int, fault: string}>
     */
    public static function unwrappedNewsIn(array $statements): array
    {
        $found = [];

        foreach (self::returnedCallsIn($statements) as $call) {
            foreach ($call->getArgs() as $argument) {
                if ($argument->value instanceof New_ && ! self::standsOnePerLine($argument->value)) {
                    $found[] = ['line' => $argument->value->getStartLine(), 'fault' => self::UNWRAPPED_NEW];
                }
            }
        }

        return $found;
    }

    /**
     * Every inline argument of the statements with the call it is passed to and what it is; the argument hoister of
     * tools/refactoring/hoist-arguments.php moves exactly these.
     *
     * @param  array<Node>  $statements
     * @return list<array{argument: Node\Arg, call: CallLike, fault: string}>
     */
    public static function inlineArgumentsIn(array $statements): array
    {
        $found = [];

        $exceptionFactories = self::exceptionFactoryCallsIn($statements);

        foreach (NodeIndex::findInstanceOf($statements, CallLike::class) as $call) {
            if ($call->isFirstClassCallable() || isset($exceptionFactories[spl_object_id($call)])) {
                continue;
            }

            foreach ($call->getArgs() as $argument) {
                $fault = self::faultOf($argument->value, self::spreadsArguments($call));

                if ($fault !== null) {
                    $found[] = ['argument' => $argument, 'call' => $call, 'fault' => $fault];
                }
            }
        }

        return $found;
    }

    /**
     * The calls a return or a yield hands back directly, such as $this->states->make(...) in yield
     * $this->states->make(new Start(...)); a returned new is its own value, not a call taking one.
     *
     * @param  array<Node>  $statements
     * @return list<CallLike>
     */
    private static function returnedCallsIn(array $statements): array
    {
        $returned = [
            ...array_map(fn (Node\Stmt\Return_ $return) => $return->expr, NodeIndex::findInstanceOf($statements, Node\Stmt\Return_::class)),
            ...array_map(fn (Expr\Yield_ $yield) => $yield->value, NodeIndex::findInstanceOf($statements, Expr\Yield_::class)),
        ];

        return array_values(array_filter(
            $returned,
            fn (Expr|null $value = null) => $value instanceof CallLike && ! $value instanceof New_ && ! $value->isFirstClassCallable(),
        ));
    }

    /**
     * Whether a new takes at most two arguments, or puts each of them on a line of its own below its class name.
     */
    private static function standsOnePerLine(New_ $new): bool
    {
        $arguments = $new->getArgs();

        if (count($arguments) <= self::UNWRAPPED_ARGUMENT_LIMIT) {
            return true;
        }

        $lines = array_map(fn (Node\Arg $argument) => $argument->getStartLine(), $arguments);
        $isBelowName = min($lines) > $new->class->getEndLine();

        return $isBelowName && count(array_unique($lines)) === count($lines);
    }

    private static function faultOf(Expr $value, bool $isInSpreadCall): string|null
    {
        if (self::isConstant($value)) {
            return null;
        }

        if (self::isCall($value) && $value->getEndLine() > $value->getStartLine()) {
            return 'a call over several lines passed as an argument: name it as a private method';
        }

        if (self::isCall($value) && self::buildsString($value)) {
            return 'a call building a string from several values passed as an argument: name it as a private method';
        }

        if ($isInSpreadCall && self::holdsCallWithArguments($value)) {
            return 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method';
        }

        return null;
    }

    /**
     * Whether the call's arguments run over several lines and there are several of them: one argument wrapped in a
     * call, such as new JsonResponse(...), is not a list of work.
     */
    private static function spreadsArguments(CallLike $call): bool
    {
        $arguments = $call->getArgs();

        if (count($arguments) < 2) {
            return false;
        }

        $lastLine = max(array_map(fn (Node\Arg $argument) => $argument->getEndLine(), $arguments));

        return $lastLine > self::nameLineOf($call);
    }

    /**
     * The line the call's name stands on, so a chain before it does not count as its arguments.
     */
    private static function nameLineOf(CallLike $call): int
    {
        return match (true) {
            $call instanceof MethodCall, $call instanceof NullsafeMethodCall, $call instanceof StaticCall,
            $call instanceof FuncCall => $call->name->getEndLine(),
            $call instanceof New_ => $call->class->getEndLine(),
            default => $call->getStartLine(),
        };
    }

    /**
     * Whether the expression holds no variable and calls only on constants: a literal, a class name, an enum case, an
     * array of them, or a call that takes only those, such as a grammar rule written as OptionGrammar::valued('-d') or
     * $this->flags('-a').
     */
    private static function isConstant(Node $value): bool
    {
        if ($value instanceof Node\Scalar || $value instanceof Expr\ConstFetch || $value instanceof Expr\ClassConstFetch) {
            return ! $value instanceof InterpolatedString;
        }

        if ($value instanceof Expr\Array_) {
            return array_all($value->items, fn (Node\ArrayItem $item) => self::isConstant($item->value)
                && ($item->key === null || self::isConstant($item->key)));
        }

        if ($value instanceof Expr\UnaryMinus) {
            return self::isConstant($value->expr);
        }

        if (! $value instanceof CallLike || $value->isFirstClassCallable()
            || ! array_all($value->getArgs(), fn (Node\Arg $argument) => self::isConstant($argument->value))) {
            return false;
        }

        return match (true) {
            $value instanceof FuncCall => $value->name instanceof Node\Name,
            $value instanceof StaticCall, $value instanceof New_ => $value->class instanceof Node\Name,
            $value instanceof MethodCall => self::isConstant($value->var) || self::isCurrent($value->var),
            default => false,
        };
    }

    private static function isCurrent(Expr $value): bool
    {
        return $value instanceof Expr\Variable && $value->name === 'this';
    }

    /**
     * The new self() and new static() calls of exception classes, whose message an exception's factory builds as its
     * own work; any other class's new self() is checked like every call.
     *
     * @param  array<Node>  $statements
     * @return array<int, true>
     */
    private static function exceptionFactoryCallsIn(array $statements): array
    {
        $calls = [];

        foreach (NodeIndex::findInstanceOf($statements, Node\Stmt\Class_::class) as $class) {
            if (! self::isException($class)) {
                continue;
            }

            foreach (NodeIndex::findInstanceOf($class->stmts, New_::class) as $made) {
                if ($made->class instanceof Node\Name && in_array($made->class->toString(), ['self', 'static'], true)) {
                    $calls[spl_object_id($made)] = true;
                }
            }
        }

        return $calls;
    }

    private static function isException(Node\Stmt\Class_ $class): bool
    {
        $parent = $class->extends?->getLast() ?? '';

        return str_ends_with($parent, 'Exception') || str_ends_with($parent, 'Error');
    }

    /**
     * Whether the value holds a call with arguments anywhere inside it, such as 'load_'.str_replace('.', '_', $key) or
     * a ternary choosing between two calls. A closure's body is its own work, and an array or a new object lists its
     * values by name or place, so neither is searched.
     */
    private static function holdsCallWithArguments(Expr $value): bool
    {
        $isSameWork = $value instanceof Expr\Closure || $value instanceof Expr\ArrowFunction;
        $listsValues = $value instanceof Expr\Array_ || $value instanceof New_;

        if ($isSameWork || $listsValues || self::isConstant($value)) {
            return false;
        }

        if ($value instanceof CallLike && ! $value->isFirstClassCallable() && $value->getArgs() !== []) {
            return true;
        }

        foreach ($value->getSubNodeNames() as $name) {
            foreach (is_array($value->{$name}) ? $value->{$name} : [$value->{$name}] as $child) {
                $inner = $child instanceof Node\Arg ? $child->value : $child;

                if ($inner instanceof Expr && self::holdsCallWithArguments($inner)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @phpstan-assert-if-true FuncCall|MethodCall|NullsafeMethodCall|StaticCall $value
     *
     * @return bool
     */
    private static function isCall(Expr $value): bool
    {
        return $value instanceof FuncCall || $value instanceof MethodCall || $value instanceof NullsafeMethodCall
            || $value instanceof StaticCall;
    }

    private static function buildsString(FuncCall|MethodCall|NullsafeMethodCall|StaticCall $call): bool
    {
        if ($call->isFirstClassCallable()) {
            return false;
        }

        foreach ($call->getArgs() as $argument) {
            if (self::valuesIn($argument->value) >= self::BUILT_STRING_VALUE_MINIMUM) {
                return true;
            }
        }

        return false;
    }

    /**
     * How many values a string expression puts together: the interpolated values of a string, or the parts of a
     * concatenation that are not plain text.
     */
    private static function valuesIn(Node $value): int
    {
        if ($value instanceof InterpolatedString) {
            return count(array_filter($value->parts, fn (Node $piece) => ! $piece instanceof InterpolatedStringPart));
        }

        if ($value instanceof Concat) {
            return self::valuesIn($value->left) + self::valuesIn($value->right);
        }

        return $value instanceof Node\Scalar ? 0 : 1;
    }

    // ----------[ Tests ]----------

    /**
     * No call takes an argument that works something out inline, a call over several lines or a call that builds a string
     * from several values: a private method named for what it answers takes its place.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('no call takes an argument that works something out inline', ['tests/Fixtures/InlineArguments'], [['line' => 16, 'fault' => 'a call over several lines passed as an argument: name it as a private method'], ['line' => 24, 'fault' => 'a call building a string from several values passed as an argument: name it as a private method'], ['line' => 29, 'fault' => 'a call building a string from several values passed as an argument: name it as a private method'], ['line' => 35, 'fault' => 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method'], ['line' => 69, 'fault' => 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method'], ['line' => 77, 'fault' => 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method'], ['line' => 33, 'fault' => 'a new with more than two arguments in a returned or yielded call: wrap one argument per line with php tools/refactor break-long-calls --apply'], ['line' => 38, 'fault' => 'a new with more than two arguments in a returned or yielded call: wrap one argument per line with php tools/refactor break-long-calls --apply'], ['line' => 48, 'fault' => 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method']]), new FixtureCase('a spread call a built string a call in a spread call and an unwrapped returned new are listed and the allowed shapes are not', ['tests/Fixtures/InlineArguments'], [['line' => 16, 'fault' => 'a call over several lines passed as an argument: name it as a private method'], ['line' => 24, 'fault' => 'a call building a string from several values passed as an argument: name it as a private method'], ['line' => 29, 'fault' => 'a call building a string from several values passed as an argument: name it as a private method'], ['line' => 35, 'fault' => 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method'], ['line' => 69, 'fault' => 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method'], ['line' => 77, 'fault' => 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method'], ['line' => 33, 'fault' => 'a new with more than two arguments in a returned or yielded call: wrap one argument per line with php tools/refactor break-long-calls --apply'], ['line' => 38, 'fault' => 'a new with more than two arguments in a returned or yielded call: wrap one argument per line with php tools/refactor break-long-calls --apply'], ['line' => 48, 'fault' => 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method']]), new FixtureCase('the tool leaves only the unwrapped news it does not hoist', ['tests/Fixtures/InlineArguments'], [['line' => 16, 'fault' => 'a call over several lines passed as an argument: name it as a private method'], ['line' => 24, 'fault' => 'a call building a string from several values passed as an argument: name it as a private method'], ['line' => 29, 'fault' => 'a call building a string from several values passed as an argument: name it as a private method'], ['line' => 35, 'fault' => 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method'], ['line' => 69, 'fault' => 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method'], ['line' => 77, 'fault' => 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method'], ['line' => 33, 'fault' => 'a new with more than two arguments in a returned or yielded call: wrap one argument per line with php tools/refactor break-long-calls --apply'], ['line' => 38, 'fault' => 'a new with more than two arguments in a returned or yielded call: wrap one argument per line with php tools/refactor break-long-calls --apply'], ['line' => 48, 'fault' => 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method']])];
            }

            private const string FIXTURE = 'tests/Fixtures/InlineArguments';

            private const string FIX = 'Name each worked-out argument; php tools/refactor hoist-arguments --apply [--in=<folders>] '
                .'moves most into named variables:';

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_no_call_takes_an_argument_that_works_something_out_inline(): void
            {
                $faults = $this->faultsIn([base_path('app'), ...DomainFileReader::domainCode()]);

                $this->assertNoResults($faults, self::FIX."\n".implode("\n", $faults));
            }

            public function test_a_spread_call_a_built_string_a_call_in_a_spread_call_and_an_unwrapped_returned_new_are_listed_and_the_allowed_shapes_are_not(): void
            {
                preg_match_all('#InlineArguments/(\w+)\.php:(\d+)\t#', implode("\n", $this->faultsIn([base_path(self::FIXTURE)])), $found, PREG_SET_ORDER);

                $actual = array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found);
                $this->assertSame(
                    [
                        'CopyService:16',
                        'CopyService:24',
                        'CopyService:29',
                        'CopyService:35',
                        'CopyService:69',
                        'CopyService:77',
                        'StartedState:33',
                        'StartedState:38',
                        'StartedState:48',
                    ],
                    $actual,
                );
            }

            public function test_the_tool_leaves_only_the_unwrapped_news_it_does_not_hoist(): void
            {
                $found = self::findingsAfterTool(new ArgumentHoister(), InlineArgumentScan::class, [self::FIXTURE]);

                $unwrapped = array_filter(array_column($found, 'fault'), fn (string $fault) => str_starts_with($fault, 'a new with'));

                $this->assertCount(count($found), $unwrapped);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (ArchitectureTester::findingsInFolders(InlineArgumentScan::class, $folders) as $path => $results) {
                    // The shell rule tables are data written as calls: a method per rule would only scatter the table.
                    if (str_contains($path, '/app/Shell/Rules/BuiltIn/')) {
                        continue;
                    }

                    foreach ($results as $result) {
                        $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
                    }
                }

                return $faults;
            }
        };
    }
}
