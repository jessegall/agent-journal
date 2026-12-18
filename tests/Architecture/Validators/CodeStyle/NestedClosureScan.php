<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BinaryOp\BooleanAnd;
use PhpParser\Node\Expr\BinaryOp\BooleanOr;
use PhpParser\Node\Expr\BinaryOp\LogicalAnd;
use PhpParser\Node\Expr\BinaryOp\LogicalOr;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\Variable;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Tools\CodeStyle\ClosureNamer;

/**
 * The closures of a file that read inside out: one kept in a local variable to be called or passed on later, one that
 * holds another closure, and a loop given a closure as one side of a condition. A private method named for what it
 * answers takes their place, passed on as $this->method(...) where a callable is needed.
 *
 * @extends CodeValidator<array{line: int, fault: string}>
 */
final readonly class NestedClosureScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'nested-closures-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Assign::class) as $assign) {
            if ($assign->var instanceof Variable && self::isClosure($assign->expr)) {
                $results[] = [
                    'line' => $assign->getStartLine(),
                    'fault' => 'a closure kept in a local variable: make it a private method',
                ];
            }
        }

        foreach (NodeIndex::find($file->statements, self::isClosure(...)) as $closure) {
            $body = match (true) {
                $closure instanceof ArrowFunction => [$closure->expr],
                $closure instanceof Closure => $closure->stmts,
                default => [],
            };

            if (NodeIndex::findFirst($body, self::isClosure(...)) !== null) {
                $results[] = [
                    'line' => $closure->getStartLine(),
                    'fault' => 'a closure that holds another closure: make the inner one a private method',
                ];
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, BinaryOp::class) as $condition) {
            if (! self::isCondition($condition)) {
                continue;
            }

            foreach ([
                $condition->left,
                $condition->right,
            ] as $side) {
                $side = $side instanceof BooleanNot ? $side->expr : $side;

                if (self::takesClosure($side)) {
                    $results[] = [
                        'line' => $side->getStartLine(),
                        'fault' => 'a loop with a closure as one side of a condition: name it as a private method',
                    ];
                }
            }
        }

        return $results;
    }

    /**
     * @param  Node  $node
     *
     * @phpstan-assert-if-true BooleanAnd|BooleanOr|LogicalAnd|LogicalOr $node
     *
     * @return bool
     */
    private static function isCondition(Node $node): bool
    {
        return $node instanceof BooleanAnd || $node instanceof BooleanOr || $node instanceof LogicalAnd
            || $node instanceof LogicalOr;
    }

    /**
     * Whether the expression is a call given a closure, such as array_any($owners, fn ...) or $tasks->contains(fn ...).
     */
    private static function takesClosure(Node $node): bool
    {
        return $node instanceof CallLike && ! $node->isPartialFunctionApplication()
            && array_any($node->getArgs(), fn (Node\Arg $argument) => self::isClosure($argument->value));
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isClosure(Node $node): bool
    {
        return $node instanceof Closure || $node instanceof ArrowFunction;
    }

    // ----------[ Tests ]----------

    /**
     * No closure is kept in a local variable and no closure holds another: each is a private method, passed on as a
     * first-class callable where a callable is needed.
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
                    new FixtureCase('no closure of the project is kept nested or a looping side of a condition', ['tests/Fixtures/NestedClosures'], [
                        [
                            'line' => 19,
                            'fault' => 'a closure kept in a local variable: make it a private method',
                        ],
                        [
                            'line' => 26,
                            'fault' => 'a closure that holds another closure: make the inner one a private method',
                        ],
                        [
                            'line' => 31,
                            'fault' => 'a loop with a closure as one side of a condition: name it as a private method',
                        ],
                    ]),
                    new FixtureCase('a kept a nested and a looping closure are listed and a method passed on and one level are not', ['tests/Fixtures/NestedClosures'], [
                        [
                            'line' => 19,
                            'fault' => 'a closure kept in a local variable: make it a private method',
                        ],
                        [
                            'line' => 26,
                            'fault' => 'a closure that holds another closure: make the inner one a private method',
                        ],
                        [
                            'line' => 31,
                            'fault' => 'a loop with a closure as one side of a condition: name it as a private method',
                        ],
                    ]),
                    new FixtureCase('the tool leaves the kept closure and the loop whose type the tree cannot tell', ['tests/Fixtures/NestedClosures'], [
                        [
                            'line' => 19,
                            'fault' => 'a closure kept in a local variable: make it a private method',
                        ],
                        [
                            'line' => 26,
                            'fault' => 'a closure that holds another closure: make the inner one a private method',
                        ],
                        [
                            'line' => 31,
                            'fault' => 'a loop with a closure as one side of a condition: name it as a private method',
                        ],
                    ]),
                ];
            }

            /**
             * The fix.
             */
            private const string FIX = 'Name each closure as a private method; php tools/refactor name-closures --list=<file of "<file>:<line> <name>" lines> --apply moves most:';

            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/NestedClosures';

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_no_closure_of_the_project_is_kept_nested_or_a_looping_side_of_a_condition(): void
            {
                $faults = $this->faultsIn([base_path('app'), ...DomainFileReader::domainCode()]);

                $this->assertNoResults($faults, self::FIX."\n".implode("\n", $faults));
            }

            public function test_a_kept_a_nested_and_a_looping_closure_are_listed_and_a_method_passed_on_and_one_level_are_not(): void
            {
                preg_match_all('#NestedClosures/(\w+)\.php:(\d+)\t#', implode("\n", $this->faultsIn([base_path(self::FIXTURE)])), $found, PREG_SET_ORDER);

                $actual = array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found);

                $this->assertSame(
                    [
                        'GrammarService:19',
                        'GrammarService:26',
                        'GrammarService:31',
                    ],
                    $actual,
                );
            }

            public function test_the_tool_leaves_the_kept_closure_and_the_loop_whose_type_the_tree_cannot_tell(): void
            {
                $file = self::FIXTURE.'/GrammarService.php';
                $tool = ClosureNamer::fromArguments(["{$file}:26 startsWithOwner", "{$file}:31 isOwnedClass"]);

                $found = self::findingsAfterTool($tool, NestedClosureScan::class, [self::FIXTURE]);

                $this->assertSame([
                    [
                        'line' => 19,
                        'fault' => 'a closure kept in a local variable: make it a private method',
                    ],
                    [
                        'line' => 31,
                        'fault' => 'a loop with a closure as one side of a condition: name it as a private method',
                    ],
                ], $found);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (CodeValidatorRegistry::findingsInFolders(NestedClosureScan::class, $folders) as $path => $results) {
                    foreach ($results as $result) {
                        $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
                    }
                }

                sort($faults);

                return $faults;
            }
        };
    }
}
