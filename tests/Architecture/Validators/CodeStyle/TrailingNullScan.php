<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\UnionType;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DeclaredTypeReader;
use Tests\Architecture\Support\TrailingNullEdit;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Tools\CodeStyle\TrailingNullRemover;

/**
 * Locates nullable parameter declarations and calls with a literal null suffix.
 *
 * @phpstan-type NullArgument array{position: int, name: string|null, line: int, start: int, end: int}
 * @phpstan-type NullCall array{class: string|null, method: string, exact: bool, arguments: non-empty-list<NullArgument>, end: int}
 * @phpstan-type NullFinding array{line: int, start: int, end: int, text: string, call: NullCall|null}
 *
 * @extends CodeValidator<NullFinding>
 */
final readonly class TrailingNullScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'trailing-null';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        return [
            ...$this->declarationsIn($file),
            ...$this->callsIn($file),
        ];
    }

    /** @return list<NullFinding> */
    public function declarationsIn(ParsedFile $file): array
    {
        $findings = [];
        $functions = NodeIndex::findInstanceOf($file->statements, FunctionLike::class);

        foreach ($functions as $function) {
            foreach (array_reverse($function->getParams()) as $parameter) {
                if (! self::canDefaultToNull($parameter)) {
                    break;
                }

                if ($parameter->default === null) {
                    $position = $parameter->getEndFilePos() + 1;

                    $findings[] = [
                        'line' => $parameter->getStartLine(),
                        'start' => $position,
                        'end' => $position,
                        'text' => ' = null',
                        'call' => null,
                    ];
                }
            }
        }

        return $findings;
    }

    /** @return list<NullFinding> */
    private function callsIn(ParsedFile $file): array
    {
        $findings = [];
        $calls = NodeIndex::findInstanceOf($file->statements, Expr\CallLike::class);

        foreach ($calls as $site) {
            if ($site->isPartialFunctionApplication()) {
                continue;
            }

            $arguments = self::nullArgumentsOf($site, $file->code);
            $target = $arguments === [] ? null : self::targetOf($site);

            if ($target !== null) {
                $findings[] = [
                    'line' => $site->getStartLine(),
                    'start' => $site->getStartFilePos(),
                    'end' => $site->getEndFilePos() + 1,
                    'text' => '',
                    'call' => [
                        ...$target,
                        'arguments' => $arguments,
                        'end' => self::endOfNulls($site, $arguments, $file->code),
                    ],
                ];
            }
        }

        return $findings;
    }

    /**
     * @param  Param  $parameter
     * @return bool
     */
    private static function canDefaultToNull(Param $parameter): bool
    {
        if ($parameter->variadic || ($parameter->default !== null && ! self::isNull($parameter->default))) {
            return false;
        }

        $type = $parameter->type;

        return $type instanceof NullableType
            || ($type instanceof Identifier && $type->toLowerString() === 'null')
            || ($type instanceof UnionType && in_array('null', DeclaredTypeReader::namesIn($type), true));
    }

    /** @return list<NullArgument> */
    private static function nullArgumentsOf(Expr\CallLike $site, string $code): array
    {
        $arguments = $site->getArgs();

        if (array_any($arguments, static fn (Arg $argument) => $argument->unpack)) {
            return [];
        }

        $nulls = [];

        foreach (array_reverse($arguments, true) as $position => $argument) {
            if (! self::isNull($argument->value)) {
                break;
            }

            $previous = $arguments[$position - 1] ?? null;
            $start = $previous === null ? $argument->getStartFilePos() : $previous->getEndFilePos() + 1;
            $end = $argument->getEndFilePos() + 1;
            $source = substr($code, $start, $end - $start);
            $trailing = $position === 0 ? substr($code, $end, $site->getEndFilePos() - $end) : '';

            if (self::containsComment($source) || self::containsComment($trailing)) {
                break;
            }

            $nulls[] = [
                'position' => $position,
                'name' => $argument->name?->toString(),
                'line' => $argument->getStartLine(),
                'start' => $start,
                'end' => $end,
            ];
        }

        return $nulls;
    }

    /** @param non-empty-list<NullArgument> $nulls */
    private static function endOfNulls(Expr\CallLike $site, array $nulls, string $code): int
    {
        $end = $nulls[0]['end'];

        if (count($nulls) !== count($site->getArgs())) {
            return $end;
        }

        $trailing = substr($code, $end, $site->getEndFilePos() - $end);

        if (self::regexMatch('/^\s*,/', $trailing, $comma)) {
            return $end + strlen($comma[0]);
        }

        return $end;
    }

    /**
     * @param  string  $source
     * @return bool
     */
    private static function containsComment(string $source): bool
    {
        return str_contains($source, '/*') || str_contains($source, '//') || str_contains($source, '#');
    }

    /**
     * @param  Expr  $expression
     * @return bool
     */
    private static function isNull(Expr $expression): bool
    {
        return $expression instanceof Expr\ConstFetch && $expression->name->toLowerString() === 'null';
    }

    /** @return array{class: string|null, method: string, exact: bool}|null */
    private static function targetOf(Expr\CallLike $site): array|null
    {
        if ($site instanceof Expr\FuncCall && $site->name instanceof Name) {
            $name = $site->name->getAttribute('namespacedName', $site->name);

            return [
                'class' => null,
                'method' => $name->toString(),
                'exact' => true,
            ];
        }

        if ($site instanceof Expr\New_ && $site->class instanceof Name) {
            $class = self::className($site->class, $site);

            if ($class === null) {
                return null;
            }

            return [
                'class' => $class,
                'method' => '__construct',
                'exact' => $site->class->toLowerString() !== 'static',
            ];
        }

        if ($site instanceof Expr\StaticCall && $site->class instanceof Name && $site->name instanceof Identifier) {
            $class = self::className($site->class, $site);

            if ($class === null) {
                return null;
            }

            return [
                'class' => $class,
                'method' => $site->name->toString(),
                'exact' => $site->class->toLowerString() !== 'static',
            ];
        }

        if ((! $site instanceof Expr\MethodCall && ! $site instanceof Expr\NullsafeMethodCall)
            || ! $site->name instanceof Identifier) {
            return null;
        }

        $receiver = $site->var;
        $class = self::receiverClass($receiver);

        if ($class === null) {
            return null;
        }

        return [
            'class' => $class,
            'method' => $site->name->toString(),
            'exact' => $receiver instanceof Expr\New_ && $receiver->class instanceof Name
                && $receiver->class->toLowerString() !== 'static',
        ];
    }

    /**
     * @param  Expr  $receiver
     * @return string|null
     */
    private static function receiverClass(Expr $receiver): string|null
    {
        if ($receiver instanceof Expr\New_ && $receiver->class instanceof Name) {
            return self::className($receiver->class, $receiver);
        }

        if (self::isCurrent($receiver)) {
            return self::className(new Name('self'), $receiver);
        }

        if ($receiver instanceof Expr\PropertyFetch && self::isCurrent($receiver->var)) {
            $reader = new DeclaredTypeReader(static fn () => null);
            $types = $reader->typesOf($receiver);
            $classes = array_values(array_diff($types, ['null']));

            if (count($classes) === 1) {
                return $classes[0];
            }

            return null;
        }

        if ($receiver instanceof Expr\Variable && is_string($receiver->name)) {
            return self::variableClass($receiver);
        }

        return null;
    }

    /**
     * @param  Expr\Variable  $receiver
     * @return string|null
     */
    private static function variableClass(Expr\Variable $receiver): string|null
    {
        $function = DeclaredTypeReader::enclosing($receiver, FunctionLike::class);

        if ($function === null) {
            return null;
        }

        $assignments = NodeIndex::findInstanceOf($function->getStmts() ?? [], Expr\Assign::class);

        $assigned = array_values(array_filter($assignments, static fn (Expr\Assign $assignment) => $assignment->var
            instanceof Expr\Variable && $assignment->var->name === $receiver->name));

        if ($assigned !== []) {
            $first = $assigned[0];

            if (count($assigned) === 1 && $first->expr instanceof Expr\New_
                && $first->getEndFilePos() < $receiver->getStartFilePos()
                && $first->getAttribute('parent')?->getAttribute('parent') === $function) {
                return self::receiverClass($first->expr);
            }

            return null;
        }

        foreach ($function->getParams() as $parameter) {
            if ($parameter->var instanceof Expr\Variable && $parameter->var->name === $receiver->name) {
                $type = $parameter->type instanceof NullableType ? $parameter->type->type : $parameter->type;

                if ($type instanceof Name) {
                    return self::className($type, $receiver);
                }

                return null;
            }
        }

        return null;
    }

    /**
     * @param  Name  $name
     * @param  Node  $site
     * @return string|null
     */
    private static function className(Name $name, Node $site): string|null
    {
        $class = DeclaredTypeReader::enclosing($site, ClassLike::class);

        return match ($name->toLowerString()) {
            'self', 'static' => $class?->namespacedName?->toString(),
            'parent' => $class instanceof Node\Stmt\Class_ ? $class->extends?->toString() : null,
            default => $name->toString(),
        };
    }

    /**
     * @param  Expr  $expression
     * @return bool
     */
    private static function isCurrent(Expr $expression): bool
    {
        return $expression instanceof Expr\Variable && $expression->name === 'this';
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new /** @phpstan-import-type NullFinding from TrailingNullScan */
        class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('only omittable null arguments and trailing nullable declarations are found', ['tests/Fixtures/TrailingNulls/Note.php'], [
                        [
                            'line' => 9,
                            'start' => 180,
                            'end' => 180,
                            'text' => ' = null',
                            'call' => null,
                        ],
                        [
                            'line' => 9,
                            'start' => 150,
                            'end' => 150,
                            'text' => ' = null',
                            'call' => null,
                        ],
                        [
                            'line' => 20,
                            'start' => 551,
                            'end' => 576,
                            'text' => '',
                            'call' => [
                                'class' => 'Tests\Fixtures\TrailingNulls\Note',
                                'method' => 'open',
                                'exact' => true,
                                'arguments' => [
                                    [
                                        'position' => 1,
                                        'name' => null,
                                        'line' => 20,
                                        'start' => 569,
                                        'end' => 575,
                                    ],
                                ],
                                'end' => 575,
                            ],
                        ],
                        [
                            'line' => 21,
                            'start' => 586,
                            'end' => 608,
                            'text' => '',
                            'call' => [
                                'class' => 'Tests\Fixtures\TrailingNulls\Note',
                                'method' => 'open',
                                'exact' => true,
                                'arguments' => [
                                    [
                                        'position' => 0,
                                        'name' => 'body',
                                        'line' => 21,
                                        'start' => 597,
                                        'end' => 607,
                                    ],
                                ],
                                'end' => 607,
                            ],
                        ],
                        [
                            'line' => 22,
                            'start' => 618,
                            'end' => 640,
                            'text' => '',
                            'call' => [
                                'class' => 'Tests\Fixtures\TrailingNulls\Note',
                                'method' => 'open',
                                'exact' => true,
                                'arguments' => [
                                    [
                                        'position' => 1,
                                        'name' => null,
                                        'line' => 22,
                                        'start' => 633,
                                        'end' => 639,
                                    ],
                                    [
                                        'position' => 0,
                                        'name' => null,
                                        'line' => 22,
                                        'start' => 629,
                                        'end' => 633,
                                    ],
                                ],
                                'end' => 639,
                            ],
                        ],
                        [
                            'line' => 24,
                            'start' => 686,
                            'end' => 713,
                            'text' => '',
                            'call' => [
                                'class' => 'Tests\Fixtures\TrailingNulls\Note',
                                'method' => 'write',
                                'exact' => false,
                                'arguments' => [
                                    [
                                        'position' => 1,
                                        'name' => null,
                                        'line' => 24,
                                        'start' => 706,
                                        'end' => 712,
                                    ],
                                ],
                                'end' => 712,
                            ],
                        ],
                        [
                            'line' => 25,
                            'start' => 723,
                            'end' => 748,
                            'text' => '',
                            'call' => [
                                'class' => 'Tests\Fixtures\TrailingNulls\Note',
                                'method' => 'write',
                                'exact' => false,
                                'arguments' => [
                                    [
                                        'position' => 0,
                                        'name' => 'title',
                                        'line' => 25,
                                        'start' => 736,
                                        'end' => 747,
                                    ],
                                ],
                                'end' => 747,
                            ],
                        ],
                    ]),
                    new FixtureCase('the tool leaves only the calls no edit can drop', ['tests/Fixtures/TrailingNulls'], [
                        [
                            'line' => 9,
                            'start' => 180,
                            'end' => 180,
                            'text' => ' = null',
                            'call' => null,
                        ],
                        [
                            'line' => 9,
                            'start' => 150,
                            'end' => 150,
                            'text' => ' = null',
                            'call' => null,
                        ],
                        [
                            'line' => 20,
                            'start' => 551,
                            'end' => 576,
                            'text' => '',
                            'call' => [
                                'class' => 'Tests\Fixtures\TrailingNulls\Note',
                                'method' => 'open',
                                'exact' => true,
                                'arguments' => [
                                    [
                                        'position' => 1,
                                        'name' => null,
                                        'line' => 20,
                                        'start' => 569,
                                        'end' => 575,
                                    ],
                                ],
                                'end' => 575,
                            ],
                        ],
                        [
                            'line' => 21,
                            'start' => 586,
                            'end' => 608,
                            'text' => '',
                            'call' => [
                                'class' => 'Tests\Fixtures\TrailingNulls\Note',
                                'method' => 'open',
                                'exact' => true,
                                'arguments' => [
                                    [
                                        'position' => 0,
                                        'name' => 'body',
                                        'line' => 21,
                                        'start' => 597,
                                        'end' => 607,
                                    ],
                                ],
                                'end' => 607,
                            ],
                        ],
                        [
                            'line' => 22,
                            'start' => 618,
                            'end' => 640,
                            'text' => '',
                            'call' => [
                                'class' => 'Tests\Fixtures\TrailingNulls\Note',
                                'method' => 'open',
                                'exact' => true,
                                'arguments' => [
                                    [
                                        'position' => 1,
                                        'name' => null,
                                        'line' => 22,
                                        'start' => 633,
                                        'end' => 639,
                                    ],
                                    [
                                        'position' => 0,
                                        'name' => null,
                                        'line' => 22,
                                        'start' => 629,
                                        'end' => 633,
                                    ],
                                ],
                                'end' => 639,
                            ],
                        ],
                        [
                            'line' => 24,
                            'start' => 686,
                            'end' => 713,
                            'text' => '',
                            'call' => [
                                'class' => 'Tests\Fixtures\TrailingNulls\Note',
                                'method' => 'write',
                                'exact' => false,
                                'arguments' => [
                                    [
                                        'position' => 1,
                                        'name' => null,
                                        'line' => 24,
                                        'start' => 706,
                                        'end' => 712,
                                    ],
                                ],
                                'end' => 712,
                            ],
                        ],
                        [
                            'line' => 25,
                            'start' => 723,
                            'end' => 748,
                            'text' => '',
                            'call' => [
                                'class' => 'Tests\Fixtures\TrailingNulls\Note',
                                'method' => 'write',
                                'exact' => false,
                                'arguments' => [
                                    [
                                        'position' => 0,
                                        'name' => 'title',
                                        'line' => 25,
                                        'start' => 736,
                                        'end' => 747,
                                    ],
                                ],
                                'end' => 747,
                            ],
                        ],
                    ]),
                ];
            }

            /**
             * The fix.
             */
            private const string FIX = 'php tools/refactor trailing-nulls --apply';

            #[TimeLimit(seconds: 20, reason: 'It scans PHP source across app and every installed domain.')]
            public function test_trailing_nullable_parameters_default_to_null_and_callers_omit_trailing_nulls(): void
            {
                $folders = [
                    base_path('app'),
                    ...DomainFileReader::domainCode(),
                ];

                $findings = CodeValidatorRegistry::findingsInFolders(TrailingNullScan::class, $folders);

                $this->assertNoResults($this->faultsIn($findings));
            }

            public function test_only_omittable_null_arguments_and_trailing_nullable_declarations_are_found(): void
            {
                $path = base_path('tests/Fixtures/TrailingNulls/Note.php');
                $findings = CodeValidatorRegistry::findingsByFile(TrailingNullScan::class, [$path]);
                $faults = $this->faultsIn($findings);
                $lines = array_map(static fn (string $fault) => explode(':', $fault)[1], $faults);

                $this->assertSame(['9', '9', '20', '21', '22', '25'], $lines);
            }

            public function test_the_tool_leaves_only_the_calls_no_edit_can_drop(): void
            {
                $found = self::findingsAfterTool(new TrailingNullRemover(), TrailingNullScan::class, ['tests/Fixtures/TrailingNulls']);
                $editable = array_filter($found, static fn (array $finding) => TrailingNullEdit::editFor($finding) !== null);

                $this->assertSame([], array_values($editable));
            }

            /**
             * @param  array<string, list<NullFinding>>  $findings
             * @return list<string>
             */
            private function faultsIn(array $findings): array
            {
                $faults = [];

                foreach ($findings as $path => $locations) {
                    foreach ($locations as $finding) {
                        $edit = TrailingNullEdit::editFor($finding);

                        if ($edit !== null) {
                            $faults[] = str_replace(base_path().'/', '', $path).":{$finding['line']}: run ".self::FIX;
                        }
                    }
                }

                return $faults;
            }
        };
    }
}
