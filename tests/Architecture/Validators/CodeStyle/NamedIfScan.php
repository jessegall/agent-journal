<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Generator;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Finds if and elseif conditions that join more than two questions, which read better under a name.
 *
 * @extends CodeValidator<array{line: int, condition: string}>
 */
final readonly class NamedIfScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'named-if-v5';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (self::conditionsIn($file) as $condition) {
            $start = $condition->getStartFilePos();
            $length = $condition->getEndFilePos() + 1 - $start;

            $findings[] = [
                'line' => $condition->getStartLine(),
                'condition' => substr($file->code, $start, $length),
            ];
        }

        return $findings;
    }

    /**
     * @return Generator<mixed, Expr>
     */
    public static function conditionsIn(ParsedFile $file): Generator
    {
        foreach (NodeIndex::findOfTypes(
            $file->statements,
            [Node\Stmt\If_::class, Node\Stmt\ElseIf_::class],
            self::isConditional(...),
        ) as $statement) {
            if (($statement instanceof Stmt\If_ || $statement instanceof Stmt\ElseIf_)
                && ! self::isShortQuestion($statement->cond)) {
                yield $statement->cond;
            }
        }
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isConditional(Node $node): bool
    {
        return $node instanceof Stmt\If_ || $node instanceof Stmt\ElseIf_;
    }

    /**
     * Whether the condition reads as one short sentence: it joins at most two questions with && or ||. A condition that
     * joins more needs a name.
     */
    public static function isShortQuestion(Expr $condition): bool
    {
        return count(NodeIndex::find([$condition], self::joinsQuestions(...))) <= 1;
    }

    /**
     * Whether the node joins two questions.
     */
    private static function joinsQuestions(Node $node): bool
    {
        return $node instanceof Expr\BinaryOp\BooleanAnd
            || $node instanceof Expr\BinaryOp\BooleanOr
            || $node instanceof Expr\BinaryOp\LogicalAnd
            || $node instanceof Expr\BinaryOp\LogicalOr
            || $node instanceof Expr\BinaryOp\LogicalXor;
    }

    /**
     * Whether the condition reads as one question: a named value, a call, or enum comparisons joined with &&, || or !.
     */
    public static function isNamedQuestion(Expr $condition): bool
    {
        if (InlineLocalValidator::isComparison($condition)) {
            return true;
        }

        $question = $condition instanceof Expr\BooleanNot ? $condition->expr : $condition;

        if ($question instanceof Expr\FuncCall) {
            return ! self::hasUnnamedQuestion($question->args);
        }

        if (self::hasUnnamedQuestion([$question])) {
            return false;
        }

        return $question instanceof Expr\Variable
            || $question instanceof Expr\PropertyFetch
            || $question instanceof Expr\NullsafePropertyFetch
            || $question instanceof Expr\StaticPropertyFetch
            || $question instanceof Expr\MethodCall
            || $question instanceof Expr\NullsafeMethodCall
            || $question instanceof Expr\StaticCall
            || $question instanceof Expr\Isset_
            || $question instanceof Expr\Instanceof_
            || self::comparesWithConstant($question);
    }

    /**
     * Whether the nodes hold a call or a joined condition: a question that needs a name of its own.
     *
     * @param  array<Node>  $nodes
     * @return bool
     */
    private static function hasUnnamedQuestion(array $nodes): bool
    {
        return NodeIndex::findFirst($nodes, static fn (Node $node) => $node instanceof Expr\FuncCall
            || $node instanceof Expr\BinaryOp\BooleanAnd
            || $node instanceof Expr\BinaryOp\BooleanOr
            || $node instanceof Expr\BinaryOp\LogicalAnd
            || $node instanceof Expr\BinaryOp\LogicalOr
            || $node instanceof Expr\BinaryOp\LogicalXor) !== null;
    }

    /**
     * @param  Expr  $expression
     * @return bool
     */
    private static function comparesWithConstant(Expr $expression): bool
    {
        if (! $expression instanceof Expr\BinaryOp) {
            return false;
        }

        $compares = in_array($expression->getOperatorSigil(), ['===', '!==', '==', '!=', '<', '>', '<=', '>='], true);

        return $compares && (self::isConstant($expression->left) || self::isConstant($expression->right));
    }

    /**
     * @param  Expr  $value
     * @return bool
     */
    private static function isConstant(Expr $value): bool
    {
        return $value instanceof Expr\ConstFetch
            || $value instanceof Node\Scalar
            || ($value instanceof Expr\Array_ && $value->items === [])
            || ($value instanceof Expr\ClassConstFetch && $value->name instanceof Node\Identifier)
            || ($value instanceof Expr\PropertyFetch && $value->var instanceof Expr\ClassConstFetch
                && $value->name instanceof Node\Identifier && in_array($value->name->name, ['name', 'value'], true));
    }

    // ----------[ Tests ]----------

    /**
     * The rule's own tests.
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
                    new FixtureCase('a guard of three questions is listed, and one or two joined pass', ['tests/Fixtures/NamedIf/Release.php'], [
                        [
                            'line' => 17,
                            'condition' => '$version !== null && $version !== self::INITIAL && ! ctype_digit($version)',
                        ],
                    ]),
                ];
            }

            #[TimeLimit(seconds: 60, reason: 'A cold cache reads PHP source across app and every installed domain.')]
            public function test_no_if_condition_joins_more_than_two_questions(): void
            {
                $folders = [base_path('app'), ...DomainFileReader::domainCode()];

                $findings = CodeValidatorRegistry::findingsInFolders(NamedIfScan::class, $folders);
                $faults = [];

                foreach ($findings as $path => $sites) {
                    foreach ($sites as $site) {
                        $file = str_replace(base_path().'/', '', $path);

                        $faults[] = "{$file}:{$site['line']} {$site['condition']}";
                    }
                }

                $this->assertNoResults($faults, 'Run php tools/refactor name-if-conditions --in=<folders> for the plan, then --list=<reviewed plan> --apply.');
            }
        };
    }
}
