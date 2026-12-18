<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\Expr\YieldFrom;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Catch_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Else_;
use PhpParser\Node\Stmt\ElseIf_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Finally_;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Nop;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\GivenDataReader;
use Tests\Architecture\Support\ModelSectionReader;
use Tests\Architecture\Support\TranslationCall;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The public methods of a file that do not read as a short story of named steps: one that nests an array or string
 * function call in another, one that runs past the most statements a story holds, and one that builds a value from a
 * spread of two calls or a ternary choosing between calls. A private method named for what it answers takes the work.
 *
 * @extends CodeValidator<array{line: int, method: string, fault: string}>
 */
final readonly class PublicMethodStoryScan extends CodeValidator
{
    /**
     * The most statements a public method's story holds.
     */
    public const int MOST_STATEMENTS = 8;

    /**
     * The migrations.
     */
    private const string MIGRATIONS = '/migrations/';

    /**
     * The InteractsWithBus methods that run a child command.
     */
    private const array CHILD_RUNNERS = [
        'child',
        'childResult',
    ];

    /**
     * The long method.
     */
    public const string LONG_METHOD = 'more statements than a story holds: name the steps as private methods';

    /**
     * The method of a model that sets the values of a Data.
     */
    private const string TAKE_DATA = 'fillFromData';

    /**
     * The sections of a model whose methods create or change it.
     */
    private const array CHANGE_SECTIONS = [
        'Constructors',
        'Mutations',
    ];

    /**
     * The nodes that count as no statement: a clause of another statement, or an empty one.
     */
    private const array UNCOUNTED_STATEMENTS = [
        Nop::class,
        Catch_::class,
        Else_::class,
        ElseIf_::class,
        Finally_::class,
    ];

    /**
     * The starts of the names of PHP's array and string functions.
     */
    private const array LIST_AND_TEXT_FUNCTION_STARTS = [
        'array_',
        'str',
        'substr',
        'mb_',
        'preg_',
    ];

    /**
     * PHP's array and string functions whose names have no shared start.
     */
    private const array LIST_AND_TEXT_FUNCTIONS = [
        'count',
        'explode',
        'implode',
        'in_array',
        'iterator_to_array',
        'lcfirst',
        'ltrim',
        'rtrim',
        'sprintf',
        'trim',
        'ucfirst',
        'ucwords',
    ];

    /**
     * The nested call.
     */
    private const string NESTED_CALL = 'an array or string function call inside another: name the inner value as a local or the whole as a private method';

    /**
     * The spread calls.
     */
    private const string SPREAD_CALLS = 'a value built from a spread of two calls: name the combined value as a private method';

    /**
     * The ternary calls.
     */
    private const string TERNARY_CALLS = 'a ternary choosing between calls: name the choice as a private method';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'public-method-stories-12';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        // A migration's up and down define tables, a list of columns rather than a story.
        if (str_contains($file->path, self::MIGRATIONS)) {
            return [];
        }

        $methods = NodeIndex::findInstanceOf($file->statements, ClassMethod::class);
        $stories = array_filter($methods, self::isPublicStory(...));
        $changes = self::modelChangesIn($file);
        $faults = [];

        foreach ($stories as $story) {
            $found = self::faultsOf($story);
            $isModelChange = in_array($story, $changes, true);

            $faults = [
                ...$faults,
                ...$isModelChange ? self::withoutLength($found) : $found,
            ];
        }

        return $faults;
    }

    /**
     * The methods of the file's models that create or change the model. Each does its whole job itself, however long.
     *
     * @param  ParsedFile  $file
     * @return list<ClassMethod>
     */
    private static function modelChangesIn(ParsedFile $file): array
    {
        $models = array_filter(NodeIndex::findInstanceOf($file->statements, Class_::class), GivenDataReader::isModel(...));
        $sections = $models === [] ? [] : ModelSectionReader::markedSections($file->code);
        $changes = [];

        foreach ($models as $model) {
            foreach ($model->getMethods() as $method) {
                $above = array_filter($sections, static fn (int $start): bool => $start < $method->getStartFilePos(), ARRAY_FILTER_USE_KEY);

                if (in_array(end($above), self::CHANGE_SECTIONS, true)) {
                    $changes[] = $method;
                }
            }
        }

        return $changes;
    }

    /**
     * The faults without the one on the length of the method.
     *
     * @param  list<array{line: int, method: string, fault: string}>  $faults
     * @return list<array{line: int, method: string, fault: string}>
     */
    private static function withoutLength(array $faults): array
    {
        return array_values(array_filter($faults, static fn (array $fault): bool => $fault['fault'] !== self::LONG_METHOD));
    }

    /**
     * @param  ClassMethod  $method
     * @return bool
     */
    private static function isPublicStory(ClassMethod $method): bool
    {
        return $method->isPublic() && $method->stmts !== null;
    }

    /**
     * @param  ClassMethod  $method
     * @return list<array{line: int, method: string, fault: string}>
     */
    private static function faultsOf(ClassMethod $method): array
    {
        $statements = $method->stmts ?? [];
        $nestedCalls = array_filter(NodeIndex::findInstanceOf($statements, FuncCall::class), self::holdsListOrTextCall(...));
        $spreads = array_filter(NodeIndex::findInstanceOf($statements, Array_::class), self::spreadsTwoCalls(...));
        $ternaries = array_filter(NodeIndex::findInstanceOf($statements, Ternary::class), self::choosesBetweenCalls(...));
        $longMethods = self::statementCountOf($method) > self::MOST_STATEMENTS ? [$method] : [];

        return [
            ...self::faultsAt($longMethods, $method, self::LONG_METHOD),
            ...self::faultsAt($nestedCalls, $method, self::NESTED_CALL),
            ...self::faultsAt($spreads, $method, self::SPREAD_CALLS),
            ...self::faultsAt($ternaries, $method, self::TERNARY_CALLS),
        ];
    }

    /**
     * How many statements the method holds, those inside its blocks and closures too; a catch, an else and a finally
     * belong to their statement and count as none, and filling a record's properties counts as one step however many
     * it sets, guarded by an if each or not, as a model's create and its changes do.
     */
    private static function statementCountOf(ClassMethod $method): int
    {
        $statements = NodeIndex::findInstanceOf($method->stmts ?? [], Stmt::class);
        $counted = array_filter($statements, self::isCountedStatement(...));
        $fillings = array_filter($counted, self::fills(...));
        $insideFillings = array_merge([], ...array_map(self::bodyOf(...), array_values($fillings)));
        $steps = array_filter($counted, static fn (Stmt $statement): bool => ! in_array($statement, $insideFillings, true));
        $unfilled = array_filter($steps, self::isUnfilling(...));
        $fillingStep = $fillings === [] ? 0 : 1;

        return count($unfilled) + $fillingStep;
    }

    /**
     * Whether the statement fills a record: it sets a property, takes the values of a Data, or is an if with no else that
     * only sets properties and asserts.
     */
    private static function fills(Stmt $statement): bool
    {
        if (self::setsProperty($statement) || self::takesData($statement)) {
            return true;
        }

        $isPlainIf = $statement instanceof If_ && $statement->else === null && $statement->elseifs === [];

        return $isPlainIf && array_all($statement->stmts, self::setsOrAsserts(...));
    }

    /**
     * Whether the statement sets the values of a Data on a model in one call.
     */
    private static function takesData(Stmt $statement): bool
    {
        return $statement instanceof Expression
            && $statement->expr instanceof MethodCall
            && $statement->expr->name instanceof Identifier
            && $statement->expr->name->toString() === self::TAKE_DATA;
    }

    /**
     * Whether the statement is no part of filling a record.
     */
    private static function isUnfilling(Stmt $statement): bool
    {
        return ! self::fills($statement);
    }

    /**
     * The statements inside a filling if, none for a lone property set.
     *
     * @param  Stmt  $statement
     * @return list<Stmt>
     */
    private static function bodyOf(Stmt $statement): array
    {
        if (! $statement instanceof If_) {
            return [];
        }

        return NodeIndex::findInstanceOf($statement->stmts, Stmt::class);
    }

    /**
     * Whether the statement sets a property or calls an assert.
     */
    private static function setsOrAsserts(Stmt $statement): bool
    {
        return self::setsProperty($statement) || self::callsAssert($statement);
    }

    /**
     * Whether the statement sets a property of an object, such as $this->status = ... or $link->folder = ....
     */
    private static function setsProperty(Stmt $statement): bool
    {
        return $statement instanceof Expression
            && $statement->expr instanceof Assign
            && $statement->expr->var instanceof PropertyFetch;
    }

    /**
     * Whether the statement calls an assert, such as self::assertValidTitle(...) or $this->assertOpen().
     */
    private static function callsAssert(Stmt $statement): bool
    {
        $call = $statement instanceof Expression ? $statement->expr : null;
        $isCall = $call instanceof MethodCall || $call instanceof StaticCall;

        return $isCall && $call->name instanceof Identifier && str_starts_with($call->name->toString(), 'assert');
    }

    /**
     * @param  Stmt  $statement
     * @return bool
     */
    private static function isCountedStatement(Stmt $statement): bool
    {
        return ! in_array($statement::class, self::UNCOUNTED_STATEMENTS, true) && ! self::yieldsChildDirectly($statement);
    }

    /**
     * Whether the statement yields a child command itself, alone, to use its result or through child() and
     * childResult(): a step of the story. A yield from another method of the class hands the steps on and counts.
     */
    private static function yieldsChildDirectly(Stmt $statement): bool
    {
        if (! $statement instanceof Expression) {
            return false;
        }

        $delegations = array_filter(NodeIndex::findInstanceOf([$statement], YieldFrom::class), self::handsOnToMethod(...));

        if ($delegations !== []) {
            return false;
        }

        return NodeIndex::findFirst([$statement], static fn (Node $node) => $node instanceof Yield_ || $node instanceof YieldFrom) !== null;
    }

    /**
     * @param  YieldFrom  $yielded
     * @return bool
     */
    private static function handsOnToMethod(YieldFrom $yielded): bool
    {
        $call = $yielded->expr;

        $runsChild = $call instanceof MethodCall
            && $call->name instanceof Identifier
            && in_array($call->name->toString(), self::CHILD_RUNNERS, true);

        return $call instanceof MethodCall && ! $runsChild;
    }

    /**
     * @param  array<int, Node>  $faultyNodes
     * @param  ClassMethod  $method
     * @param  string  $fault
     * @return list<array{line: int, method: string, fault: string}>
     */
    private static function faultsAt(array $faultyNodes, ClassMethod $method, string $fault): array
    {
        $faults = [];

        foreach ($faultyNodes as $faultyNode) {
            $faults[] = [
                'line' => $faultyNode->getStartLine(),
                'method' => $method->name->toString(),
                'fault' => $fault,
            ];
        }

        return $faults;
    }

    /**
     * @param  FuncCall  $call
     * @return bool
     */
    private static function holdsListOrTextCall(FuncCall $call): bool
    {
        if (! self::isListOrTextCall($call)) {
            return false;
        }

        return array_any($call->getArgs(), self::isWorkedOutArgument(...));
    }

    /**
     * Whether the argument is a list or text call that works something out in its own arguments; one of plain values, such
     * as array_values(array_diff($now, $before)), may stand in place.
     */
    private static function isWorkedOutArgument(Arg $argument): bool
    {
        $inner = $argument->value;

        return $inner instanceof FuncCall
            && self::isListOrTextCall($inner)
            && array_any($inner->getArgs(), self::holdsCall(...));
    }

    /**
     * Whether the argument calls something with arguments; what a closure calls is work of its own, and a partial call
     * or a call without arguments is a value.
     */
    private static function holdsCall(Arg $argument): bool
    {
        if ($argument->value instanceof Closure || $argument->value instanceof ArrowFunction) {
            return false;
        }

        return NodeIndex::findFirst([$argument->value], static fn (Node $node): bool => $node instanceof CallLike
            && ! $node->isPartialFunctionApplication()
            && $node->getArgs() !== []) !== null;
    }

    /**
     * @param  FuncCall  $call
     * @return bool
     */
    private static function isListOrTextCall(FuncCall $call): bool
    {
        if (! $call->name instanceof Name || $call->isPartialFunctionApplication()) {
            return false;
        }

        $name = strtolower($call->name->getLast());

        return in_array($name, self::LIST_AND_TEXT_FUNCTIONS, true) || self::startsLikeListOrTextFunction($name);
    }

    /**
     * @param  string  $name
     * @return bool
     */
    private static function startsLikeListOrTextFunction(string $name): bool
    {
        foreach (self::LIST_AND_TEXT_FUNCTION_STARTS as $start) {
            if (str_starts_with($name, $start)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  Array_  $array
     * @return bool
     */
    private static function spreadsTwoCalls(Array_ $array): bool
    {
        $spreadCalls = array_filter($array->items, self::isSpreadCall(...));

        return count($spreadCalls) >= 2;
    }

    /**
     * Whether the item spreads what a function gives; a spread of a named method reads as that name.
     */
    private static function isSpreadCall(ArrayItem $item): bool
    {
        return $item->unpack && $item->value instanceof FuncCall;
    }

    /**
     * @param  Ternary  $ternary
     * @return bool
     */
    private static function choosesBetweenCalls(Ternary $ternary): bool
    {
        $choices = [
            $ternary->if,
            $ternary->else,
        ];

        return array_all($choices, static fn (Node|null $choice = null): bool => $choice instanceof CallLike && ! TranslationCall::is($choice));
    }

    // ----------[ Tests ]----------

    /**
     * A public method reads as a short story of named steps: it nests no function call in another, holds no more statements
     * than a story does, and builds no value from a spread of calls or a ternary choosing between calls.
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
                    new FixtureCase('every public method reads as a short story of named steps', ['tests/Fixtures/PublicMethodStories'], [
                        [
                            'line' => 18,
                            'method' => 'nested',
                            'fault' => 'an array or string function call inside another: name the inner value as a local or the whole as a private method',
                        ],
                        [
                            'line' => 18,
                            'method' => 'nested',
                            'fault' => 'a value built from a spread of two calls: name the combined value as a private method',
                        ],
                        [
                            'line' => 23,
                            'method' => 'selected',
                            'fault' => 'a ternary choosing between calls: name the choice as a private method',
                        ],
                        [
                            'line' => 26,
                            'method' => 'long',
                            'fault' => 'more statements than a story holds: name the steps as private methods',
                        ],
                        [
                            'line' => 40,
                            'method' => 'nestedLong',
                            'fault' => 'more statements than a story holds: name the steps as private methods',
                        ],
                    ]),
                    new FixtureCase('a nested call a spread call a ternary between calls and a long method are listed and a story and private steps are not', ['tests/Fixtures/PublicMethodStories'], [
                        [
                            'line' => 18,
                            'method' => 'nested',
                            'fault' => 'an array or string function call inside another: name the inner value as a local or the whole as a private method',
                        ],
                        [
                            'line' => 18,
                            'method' => 'nested',
                            'fault' => 'a value built from a spread of two calls: name the combined value as a private method',
                        ],
                        [
                            'line' => 23,
                            'method' => 'selected',
                            'fault' => 'a ternary choosing between calls: name the choice as a private method',
                        ],
                        [
                            'line' => 26,
                            'method' => 'long',
                            'fault' => 'more statements than a story holds: name the steps as private methods',
                        ],
                        [
                            'line' => 40,
                            'method' => 'nestedLong',
                            'fault' => 'more statements than a story holds: name the steps as private methods',
                        ],
                    ]),
                ];
            }

            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/PublicMethodStories';

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_every_public_method_reads_as_a_short_story_of_named_steps(): void
            {
                $folders = [
                    base_path('app'),
                    ...DomainFileReader::domainCode(),
                ];

                $faults = $this->faultsIn($folders);

                $this->assertNoResults(array_values(array_filter($faults, self::isShortMethodFault(...))));
                $this->assertNoResults(self::longMethodsAmong($faults));
            }

            public function test_a_nested_call_a_spread_call_a_ternary_between_calls_and_a_long_method_are_listed_and_a_story_and_private_steps_are_not(): void
            {
                $faults = $this->faultsIn([base_path(self::FIXTURE)]);

                preg_match_all('#PublicMethodStories/(\w+)\.php:(\d+)\t(\w+)#', implode("\n", $faults), $found, PREG_SET_ORDER);

                $locations = array_map($this->locationOf(...), $found);

                $this->assertSame([
                    [
                        'PropsReader',
                        18,
                        'nested',
                    ],
                    [
                        'PropsReader',
                        18,
                        'nested',
                    ],
                    [
                        'PropsReader',
                        23,
                        'selected',
                    ],
                    [
                        'PropsReader',
                        26,
                        'long',
                    ],
                    [
                        'PropsReader',
                        40,
                        'nestedLong',
                    ],
                ], $locations);
            }

            /**
             * @param  string  $fault
             * @return bool
             */
            private static function isShortMethodFault(string $fault): bool
            {
                return ! str_ends_with($fault, PublicMethodStoryScan::LONG_METHOD);
            }

            /**
             * Each long method as "path method", counted.
             *
             * @param  list<string>  $faults
             * @return array<string, int>
             */
            private static function longMethodsAmong(array $faults): array
            {
                $long = array_diff($faults, array_filter($faults, self::isShortMethodFault(...)));
                $methods = array_map(self::methodOf(...), $long);

                sort($methods);

                return array_count_values($methods);
            }

            /**
             * The file and method of a fault, without its line, so a method that moves stays the same entry.
             */
            private static function methodOf(string $fault): string
            {
                return (string) preg_replace('#^(.+):\\d+\\t(\\w+): .*$#', '$1 $2', $fault);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (CodeValidatorRegistry::findingsInFolders(PublicMethodStoryScan::class, $folders) as $path => $results) {
                    foreach ($results as $result) {
                        $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['method']}: {$result['fault']}";
                    }
                }

                return $faults;
            }

            /**
             * The fixture class, line and method of one fault.
             *
             * @param  array<int, string>  $match
             * @return array{string, int, string}
             */
            private function locationOf(array $match): array
            {
                return [
                    $match[1],
                    (int) $match[2],
                    $match[3],
                ];
            }
        };
    }
}
