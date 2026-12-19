<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Tools\CodeStyle\IfConditionInliner;

/**
 * Finds a variable that holds one condition and is read only by the if right below it, which can hold it itself:
 * `$isLink = is_link($path); if ($isLink)` reads better as `if (is_link($path))`.
 *
 * @phpstan-type Fold array{
 *     line: int,
 *     variable: string,
 *     condition: string,
 *     assignmentStart: int,
 *     ifStart: int,
 *     conditionStart: int,
 *     conditionEnd: int,
 * }
 * @phpstan-type StatementHolder Stmt\If_|Stmt\ElseIf_|Stmt\Else_|Stmt\Foreach_|Stmt\For_|Stmt\While_|Stmt\Do_
 *     |Stmt\TryCatch|Stmt\Catch_|Stmt\Finally_|Stmt\Case_|Stmt\Block
 *
 * @extends CodeValidator<Fold>
 */
final readonly class SingleUseIfConditionScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'single-use-if-condition-v1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, FunctionLike::class) as $function) {
            foreach (self::statementListsIn($function) as $statements) {
                foreach (self::foldsIn($file->code, $function, $statements) as $start => $finding) {
                    $findings[$start] = $finding;
                }
            }
        }

        return array_values($findings);
    }

    /**
     * @param  FunctionLike  $function
     * @return list<list<Node>>
     */
    private static function statementListsIn(FunctionLike $function): array
    {
        /** @var list<StatementHolder> $holders */
        $holders = NodeIndex::find($function->getStmts() ?? [], self::holdsStatements(...));
        $lists = [array_values($function->getStmts() ?? [])];

        foreach ($holders as $holder) {
            $lists[] = array_values($holder->stmts);
        }

        return $lists;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function holdsStatements(Node $node): bool
    {
        return $node instanceof Stmt\If_
            || $node instanceof Stmt\ElseIf_
            || $node instanceof Stmt\Else_
            || $node instanceof Stmt\Foreach_
            || $node instanceof Stmt\For_
            || $node instanceof Stmt\While_
            || $node instanceof Stmt\Do_
            || $node instanceof Stmt\TryCatch
            || $node instanceof Stmt\Catch_
            || $node instanceof Stmt\Finally_
            || $node instanceof Stmt\Case_
            || $node instanceof Stmt\Block;
    }

    /**
     * @param  string  $code
     * @param  FunctionLike  $function
     * @param  list<Node>  $statements
     * @return array<int, Fold>
     */
    private static function foldsIn(string $code, FunctionLike $function, array $statements): array
    {
        $folds = [];

        foreach ($statements as $index => $statement) {
            $next = $statements[$index + 1] ?? null;

            if (! $next instanceof Stmt\If_) {
                continue;
            }

            $fold = self::foldOf($code, $function, $statement, $next);

            if ($fold !== null) {
                $folds[$statement->getStartFilePos()] = $fold;
            }
        }

        return $folds;
    }

    /**
     * @param  string  $code
     * @param  FunctionLike  $function
     * @param  Node  $statement
     * @param  Stmt\If_  $if
     * @return Fold|null
     */
    private static function foldOf(string $code, FunctionLike $function, Node $statement, Stmt\If_ $if): array|null
    {
        $assignment = $statement instanceof Stmt\Expression ? $statement->expr : null;

        if (! $assignment instanceof Expr\Assign || $statement->getComments() !== []) {
            return null;
        }

        $variable = $assignment->var;
        $question = $assignment->expr;
        $isNamed = $variable instanceof Expr\Variable && is_string($variable->name);

        if (! $isNamed || $question instanceof Expr\Variable || ! self::isSingleCondition($question)) {
            return null;
        }

        $condition = $if->cond;
        $isNegated = $condition instanceof Expr\BooleanNot;
        $read = $isNegated ? $condition->expr : $condition;
        $readsVariable = $read instanceof Expr\Variable && $read->name === $variable->name;

        if (! $readsVariable || self::usesOf($function, $variable->name) !== 2) {
            return null;
        }

        $text = self::foldedText($code, $question, $isNegated);

        if ($text === null) {
            return null;
        }

        return [
            'line' => $statement->getStartLine(),
            'variable' => $variable->name,
            'condition' => $text,
            'assignmentStart' => self::lineStartOf($code, $statement->getStartFilePos()),
            'ifStart' => self::lineStartOf($code, $if->getStartFilePos()),
            'conditionStart' => $condition->getStartFilePos(),
            'conditionEnd' => $condition->getEndFilePos() + 1,
        ];
    }

    /**
     * The condition as the if writes it: as it is, or negated, which only a call or an already negated condition
     * takes without brackets.
     */
    private static function foldedText(string $code, Expr $question, bool $isNegated): string|null
    {
        if (! $isNegated) {
            return self::textOf($code, $question);
        }

        if ($question instanceof Expr\BooleanNot) {
            return self::textOf($code, $question->expr);
        }

        $isCall = $question instanceof Expr\FuncCall
            || $question instanceof Expr\MethodCall
            || $question instanceof Expr\NullsafeMethodCall
            || $question instanceof Expr\StaticCall;

        if ($isCall) {
            return '! '.self::textOf($code, $question);
        }

        return null;
    }

    /**
     * Whether the condition is one the if may hold: a named question with at most one call, no closure and no call
     * of a closure in it.
     */
    private static function isSingleCondition(Expr $question): bool
    {
        if (! NamedIfScan::isNamedQuestion($question)) {
            return false;
        }

        $calls = NodeIndex::find([$question], self::isCallOrClosure(...));

        return count($calls) <= 1 && ! array_any($calls, self::isClosureOrItsCall(...));
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isCallOrClosure(Node $node): bool
    {
        return $node instanceof Expr\FuncCall
            || $node instanceof Expr\MethodCall
            || $node instanceof Expr\NullsafeMethodCall
            || $node instanceof Expr\StaticCall
            || $node instanceof Expr\New_
            || self::isClosure($node);
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isClosureOrItsCall(Node $node): bool
    {
        $isClosureCall = $node instanceof Expr\FuncCall && ! $node->name instanceof Node\Name;

        return $isClosureCall || self::isClosure($node);
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isClosure(Node $node): bool
    {
        return $node instanceof Expr\Closure || $node instanceof Expr\ArrowFunction;
    }

    /**
     * @param  FunctionLike  $function
     * @param  string  $name
     * @return int
     */
    private static function usesOf(FunctionLike $function, string $name): int
    {
        $variables = NodeIndex::findInstanceOf($function->getStmts() ?? [], Expr\Variable::class);
        $uses = array_filter($variables, static fn (Expr\Variable $variable) => $variable->name === $name);

        return count($uses);
    }

    /**
     * @param  string  $code
     * @param  Node  $node
     * @return string
     */
    private static function textOf(string $code, Node $node): string
    {
        $start = $node->getStartFilePos();

        return substr($code, $start, $node->getEndFilePos() + 1 - $start);
    }

    /**
     * @param  string  $code
     * @param  int  $position
     * @return int
     */
    private static function lineStartOf(string $code, int $position): int
    {
        $lineBefore = strrpos(substr($code, 0, $position), "\n");

        if ($lineBefore === false) {
            return 0;
        }

        return $lineBefore + 1;
    }

    // ----------[ Tests ]----------

    /**
     * An if holds its one condition itself: a variable that holds a single condition, with at most one call and no
     * closure, and is read only by the if below it is folded into that if. Joined conditions, chains and closures keep
     * their name, and so does a variable read again.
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
                    new FixtureCase('no if reads a variable that only holds its one condition', [
                        'tests/Fixtures/SingleUseIfCondition/Cleanup.php',
                        'tests/Fixtures/SingleUseIfCondition/cleanup-folded.txt',
                    ], [
                        [
                            'line' => 11,
                            'variable' => 'isLink',
                            'condition' => 'is_link($path)',
                            'assignmentStart' => 177,
                            'ifStart' => 212,
                            'conditionStart' => 224,
                            'conditionEnd' => 231,
                        ],
                        [
                            'line' => 17,
                            'variable' => 'isMissing',
                            'condition' => 'file_exists($path)',
                            'assignmentStart' => 272,
                            'ifStart' => 316,
                            'conditionStart' => 328,
                            'conditionEnd' => 340,
                        ],
                    ]),
                    new FixtureCase('single conditions are found but joined ones chains and variables read again are not', [
                        'tests/Fixtures/SingleUseIfCondition/Cleanup.php',
                        'tests/Fixtures/SingleUseIfCondition/cleanup-folded.txt',
                    ], [
                        [
                            'line' => 11,
                            'variable' => 'isLink',
                            'condition' => 'is_link($path)',
                            'assignmentStart' => 177,
                            'ifStart' => 212,
                            'conditionStart' => 224,
                            'conditionEnd' => 231,
                        ],
                        [
                            'line' => 17,
                            'variable' => 'isMissing',
                            'condition' => 'file_exists($path)',
                            'assignmentStart' => 272,
                            'ifStart' => 316,
                            'conditionStart' => 328,
                            'conditionEnd' => 340,
                        ],
                    ]),
                ];
            }

            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/SingleUseIfCondition/Cleanup.php';

            /**
             * The folded fixture.
             */
            private const string FOLDED_FIXTURE = 'tests/Fixtures/SingleUseIfCondition/cleanup-folded.txt';

            public function test_the_tool_leaves_the_fixture_with_nothing_to_find(): void
            {
                $found = self::findingsAfterTool(new IfConditionInliner(), SingleUseIfConditionScan::class, [
                    self::FIXTURE,
                ]);

                $this->assertSame([], $found);
            }

            public function test_the_fixer_folds_each_single_condition_into_its_if(): void
            {
                $tree = new CodebaseTree([base_path(self::FIXTURE)]);

                new IfConditionInliner()->run($tree, new Committer(false), $this->app);

                $this->assertStringEqualsFile(base_path(self::FOLDED_FIXTURE), $tree->touchedFiles()[0]->committedCode());
            }
        };
    }
}
