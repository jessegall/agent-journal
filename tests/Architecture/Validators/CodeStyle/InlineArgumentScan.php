<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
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
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\TranslationCall;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Tools\CodeStyle\ArgumentHoister;

/**
 * The arguments of a file's calls that work something out inline (a call with plain arguments, such as __('core.key') or
 * AccountMenu::of($href), is not such work), and the objects built with new for a returned or
 * yielded call that take more than two arguments on one line. An exception factory's message for new self() passes.
 *
 * @extends CodeValidator<array{line: int, fault: string}>
 */
final readonly class InlineArgumentScan extends CodeValidator
{
    /**
     * The built string value minimum.
     */
    private const int BUILT_STRING_VALUE_MINIMUM = 2;

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'inline-arguments-6';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $inlineArgumentsIn = self::inlineArgumentsIn($file->statements);

        $hoistable = array_map(
            fn (array $found) => [
                'line' => $found['argument']->value->getStartLine(),
                'fault' => $found['fault'],
            ],
            $inlineArgumentsIn,
        );

        return $hoistable;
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
            if ($call->isPartialFunctionApplication() || isset($exceptionFactories[spl_object_id($call)])) {
                continue;
            }

            foreach ($call->getArgs() as $argument) {
                $fault = self::faultOf($argument->value, self::spreadsArguments($call));

                if ($fault !== null) {
                    $found[] = [
                        'argument' => $argument,
                        'call' => $call,
                        'fault' => $fault,
                    ];
                }
            }
        }

        return $found;
    }

    /**
     * @param  Expr  $value
     * @param  bool  $isInSpreadCall
     * @return string|null
     */
    private static function faultOf(Expr $value, bool $isInSpreadCall): string|null
    {
        if (self::isConstant($value) || TranslationCall::is($value)) {
            return null;
        }

        if (self::isCall($value) && $value->getEndLine() > $value->getStartLine()) {
            return 'a call over several lines passed as an argument: name it as a private method';
        }

        if (self::isCall($value) && self::buildsString($value)) {
            return 'a call building a string from several values passed as an argument: name it as a private method';
        }

        if ($isInSpreadCall && ! self::isPlainCall($value) && self::holdsCallWithArguments($value)) {
            return 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method';
        }

        return null;
    }

    /**
     * Whether the call's arguments run over several lines and there are several of them: one argument wrapped in a
     * call, such as new JsonResponse(...), is not a list of work.
     */
    public static function spreadsArguments(CallLike $call): bool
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
        if (
            $value instanceof Node\Scalar
            || $value instanceof Expr\ConstFetch
            || $value instanceof Expr\ClassConstFetch
        ) {
            return ! $value instanceof InterpolatedString;
        }

        if ($value instanceof Expr\Array_) {
            return array_all($value->items, fn (Node\ArrayItem $item) => self::isConstant($item->value)
                && ($item->key === null || self::isConstant($item->key)));
        }

        if ($value instanceof Expr\UnaryMinus) {
            return self::isConstant($value->expr);
        }

        if (! $value instanceof CallLike || $value->isPartialFunctionApplication()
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

    /**
     * Whether the expression is a call whose arguments, and the object or class it is called on, are all plain values, such
     * as AccountMenu::of($href) or $this->states->sizeOf($source). A call that works something out in its own arguments is
     * not plain.
     */
    public static function isPlainCall(Node $value): bool
    {
        if (! $value instanceof CallLike || $value->isPartialFunctionApplication()) {
            return false;
        }

        if (! array_all($value->getArgs(), fn (Node\Arg $argument) => self::isPlainValue($argument->value))) {
            return false;
        }

        return match (true) {
            $value instanceof FuncCall => $value->name instanceof Node\Name,
            $value instanceof StaticCall, $value instanceof New_ => $value->class instanceof Node\Name,
            $value instanceof MethodCall, $value instanceof NullsafeMethodCall => self::isPlainValue($value->var),
            default => false,
        };
    }

    /**
     * Whether the expression is a plain value: a literal, a variable, a property, a constant, a class name, or an array of
     * them.
     */
    private static function isPlainValue(Node $value): bool
    {
        if ($value instanceof Node\Scalar) {
            return ! $value instanceof InterpolatedString;
        }

        return match (true) {
            $value instanceof Expr\Variable, $value instanceof Expr\ConstFetch, $value instanceof Expr\ClassConstFetch => true,
            $value instanceof Expr\PropertyFetch, $value instanceof Expr\NullsafePropertyFetch => self::isPlainValue(
                $value->var,
            ),
            $value instanceof Expr\StaticPropertyFetch => $value->class instanceof Node\Name,
            $value instanceof Expr\UnaryMinus => self::isPlainValue($value->expr),
            $value instanceof Expr\Array_ => array_all($value->items, fn (Node\ArrayItem $item) => self::isPlainValue(
                $item->value,
            )
                && ($item->key === null || self::isPlainValue($item->key))),
            default => false,
        };
    }

    /**
     * @param  Expr  $value
     * @return bool
     */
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

    /**
     * @param  Node\Stmt\Class_  $class
     * @return bool
     */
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

        if ($isSameWork || $listsValues || self::isConstant($value) || TranslationCall::is($value)) {
            return false;
        }

        if ($value instanceof CallLike && ! $value->isPartialFunctionApplication() && $value->getArgs() !== []) {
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
     * @param  Expr  $value
     *
     * @phpstan-assert-if-true FuncCall|MethodCall|NullsafeMethodCall|StaticCall $value
     *
     * @return bool
     */
    private static function isCall(Expr $value): bool
    {
        return $value instanceof FuncCall || $value instanceof MethodCall || $value instanceof NullsafeMethodCall
            || $value instanceof StaticCall;
    }

    /**
     * @param  FuncCall|MethodCall|NullsafeMethodCall|StaticCall  $call
     * @return bool
     */
    private static function buildsString(FuncCall|MethodCall|NullsafeMethodCall|StaticCall $call): bool
    {
        if ($call->isPartialFunctionApplication()) {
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

        if ($value instanceof Node\Scalar) {
            return 0;
        }

        return 1;
    }

    // ----------[ Tests ]----------

    /**
     * No call takes an argument that works something out inline, a call over several lines or a call that builds a string
     * from several values: a private method named for what it answers takes its place.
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
                    new FixtureCase('no call takes an argument that works something out inline', ['tests/Fixtures/InlineArguments'], [
                        [
                            'line' => 16,
                            'fault' => 'a call over several lines passed as an argument: name it as a private method',
                        ],
                        [
                            'line' => 24,
                            'fault' => 'a call building a string from several values passed as an argument: name it as a private method',
                        ],
                        [
                            'line' => 29,
                            'fault' => 'a call building a string from several values passed as an argument: name it as a private method',
                        ],
                        [
                            'line' => 69,
                            'fault' => 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method',
                        ],
                        [
                            'line' => 77,
                            'fault' => 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method',
                        ],
                    ]),
                    new FixtureCase('a call with plain arguments stands inline and one that works something out does not', ['tests/Fixtures/InlineArgumentsPlain'], [
                        [
                            'line' => 28,
                            'fault' => 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method',
                        ],
                        [
                            'line' => 34,
                            'fault' => 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method',
                        ],
                    ]),
                    new FixtureCase('a spread call a built string and a call in a spread call are listed and the allowed shapes are not', ['tests/Fixtures/InlineArguments'], [
                        [
                            'line' => 16,
                            'fault' => 'a call over several lines passed as an argument: name it as a private method',
                        ],
                        [
                            'line' => 24,
                            'fault' => 'a call building a string from several values passed as an argument: name it as a private method',
                        ],
                        [
                            'line' => 29,
                            'fault' => 'a call building a string from several values passed as an argument: name it as a private method',
                        ],
                        [
                            'line' => 69,
                            'fault' => 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method',
                        ],
                        [
                            'line' => 77,
                            'fault' => 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method',
                        ],
                    ]),
                    new FixtureCase('the tool moves every inline argument of the fixture', ['tests/Fixtures/InlineArguments'], [
                        [
                            'line' => 16,
                            'fault' => 'a call over several lines passed as an argument: name it as a private method',
                        ],
                        [
                            'line' => 24,
                            'fault' => 'a call building a string from several values passed as an argument: name it as a private method',
                        ],
                        [
                            'line' => 29,
                            'fault' => 'a call building a string from several values passed as an argument: name it as a private method',
                        ],
                        [
                            'line' => 69,
                            'fault' => 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method',
                        ],
                        [
                            'line' => 77,
                            'fault' => 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method',
                        ],
                    ]),
                ];
            }

            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/InlineArguments';

            /**
             * The fix.
             */
            private const string FIX = 'Name each worked-out argument; php tools/refactor hoist-arguments --apply [--in=<folders>] '
                .'moves most into named variables:';

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_no_call_takes_an_argument_that_works_something_out_inline(): void
            {
                $faults = $this->faultsIn([base_path('app'), ...DomainFileReader::domainCode()]);

                $this->assertNoResults($faults, self::FIX."\n".implode("\n", $faults));
            }

            public function test_a_spread_call_a_built_string_and_a_call_in_a_spread_call_are_listed_and_the_allowed_shapes_are_not(): void
            {
                preg_match_all('#InlineArguments/(\w+)\.php:(\d+)\t#', implode("\n", $this->faultsIn([base_path(self::FIXTURE)])), $found, PREG_SET_ORDER);

                $actual = array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found);

                $this->assertSame(
                    ['CopyService:16', 'CopyService:24', 'CopyService:29', 'CopyService:69', 'CopyService:77'],
                    $actual,
                );
            }

            public function test_the_tool_moves_every_inline_argument_of_the_fixture(): void
            {
                $this->assertSame([], self::findingsAfterTool(new ArgumentHoister(), InlineArgumentScan::class, [
                    self::FIXTURE,
                ]));
            }

            public function test_the_tool_leaves_calls_with_plain_arguments_and_moves_the_others(): void
            {
                $left = self::findingsAfterTool(new ArgumentHoister(), InlineArgumentScan::class, [
                    'tests/Fixtures/InlineArgumentsPlain',
                ]);

                $this->assertSame([
                    [
                        'line' => 35,
                        'fault' => 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method',
                    ],
                ], $left);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (CodeValidatorRegistry::findingsInFolders(
                    InlineArgumentScan::class,
                    $folders,
                ) as $path => $results) {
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
