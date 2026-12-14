<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\Match_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PhpParser\PrettyPrinter\Standard;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * @extends CodeValidator<int>
 */
final readonly class SourceShapedValueScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'source-shaped-values';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, FunctionLike::class) as $function) {
            $assigned = [];

            $findings = [
                ...$findings,
                ...self::linesIn($function->getStmts() ?? [], $assigned),
            ];
        }

        return $findings;
    }

    /**
     * @param  Node[]  $nodes
     * @param  array<string, bool>  $assigned
     * @return list<int>
     */
    private static function linesIn(array $nodes, array &$assigned): array
    {
        $lines = [];

        foreach ($nodes as $node) {
            if ($node instanceof FunctionLike) {
                continue;
            }

            foreach ($node->getSubNodeNames() as $name) {
                $child = $node->{$name};
                $children = array_filter(is_array($child) ? $child : [$child], fn (mixed $value) => $value instanceof Node);

                $lines = [
                    ...$lines,
                    ...self::linesIn($children, $assigned),
                ];
            }

            if ($node instanceof Assign && $node->var instanceof Variable && is_string($node->var->name)) {
                $assigned[$node->var->name] = self::comesFromMethod($node->expr, $assigned);
            }

            if (self::changesShape($node, $assigned)) {
                $lines[] = $node->getStartLine();
            }
        }

        return $lines;
    }

    /** @param array<string, bool> $assigned */
    private static function changesShape(Node $node, array $assigned): bool
    {
        if ($node instanceof BinaryOp\Coalesce) {
            return self::comesFromMethod($node->left, $assigned) && self::isEmptyValue($node->right);
        }

        if ($node instanceof Match_) {
            if (! self::comesFromMethod($node->cond, $assigned)) {
                return false;
            }

            $hasEmptyCase = array_any($node->arms, fn ($arm) => $arm->conds !== null
                && array_any($arm->conds, self::isEmptyValue(...)) && ! self::isSame($arm->body, $node->cond));

            return $hasEmptyCase && array_any($node->arms, fn ($arm) => self::isSame($arm->body, $node->cond));
        }

        if (! $node instanceof Ternary) {
            return false;
        }

        if ($node->if === null) {
            return self::comesFromMethod($node->cond, $assigned) && self::isEmptyValue($node->else);
        }

        $condition = $node->cond;

        if (! $condition instanceof BinaryOp\Identical && ! $condition instanceof BinaryOp\NotIdentical
            && ! $condition instanceof BinaryOp\Equal && ! $condition instanceof BinaryOp\NotEqual) {
            return false;
        }

        $sameOnMatch = $condition instanceof BinaryOp\Identical || $condition instanceof BinaryOp\Equal;
        $preserved = $sameOnMatch ? $node->else : $node->if;
        $default = $sameOnMatch ? $node->if : $node->else;

        return self::comesFromMethod($preserved, $assigned) && ! self::isSame($preserved, $default)
            && ((self::isEmptyValue($condition->left) && self::isSame($condition->right, $preserved))
                || (self::isEmptyValue($condition->right) && self::isSame($condition->left, $preserved)));
    }

    /** @param array<string, bool> $assigned */
    private static function comesFromMethod(Expr $expression, array $assigned): bool
    {
        if ($expression instanceof Variable && is_string($expression->name)) {
            return $assigned[$expression->name] ?? false;
        }

        if ($expression instanceof StaticCall && $expression->class instanceof Name) {
            $root = $expression->class->getFirst();

            return in_array($root, ['App', 'Domain', 'Tests', 'self', 'static', 'parent'], true);
        }

        return $expression instanceof MethodCall || $expression instanceof NullsafeMethodCall;
    }

    /**
     * @param  Expr  $expression
     * @return bool
     */
    private static function isEmptyValue(Expr $expression): bool
    {
        return match (true) {
            $expression instanceof String_ => $expression->value === '',
            $expression instanceof Int_ => $expression->value === 0,
            $expression instanceof Array_ => $expression->items === [],
            $expression instanceof ConstFetch => $expression->name->toLowerString() === 'null',
            default => false,
        };
    }

    /**
     * @param  Expr  $left
     * @param  Expr  $right
     * @return bool
     */
    private static function isSame(Expr $left, Expr $right): bool
    {
        $printer = new Standard();

        return $printer->prettyPrintExpr($left) === $printer->prettyPrintExpr($right);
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
                    new FixtureCase('ternary match shorthand and coalesce report a method result', ['tests/Fixtures/SourceShapedValues/ReadCursor.php'], [
                        12,
                        13,
                        17,
                        18,
                    ]),
                ];
            }

            #[TimeLimit(seconds: 15, reason: 'It scans PHP source for callers that reshape method results.')]
            public function test_method_results_are_shaped_where_they_are_returned(): void
            {
                $findings = CodeValidatorRegistry::findingsInFolders(SourceShapedValueScan::class, [
                    app_path(),
                    ...DomainFileReader::domainCode(),
                ]);

                $locations = [];

                foreach ($findings as $path => $lines) {
                    foreach ($lines as $line) {
                        $locations[] = "{$path}:{$line}";
                    }
                }

                $this->assertNoResults($locations, 'Return the required shape from the source method.');
            }

            public function test_ternary_match_shorthand_and_coalesce_report_a_method_result(): void
            {
                $path = base_path('tests/Fixtures/SourceShapedValues/ReadCursor.php');

                $this->assertSame([
                    12,
                    13,
                    17,
                    18,
                ], CodeValidatorRegistry::findings(SourceShapedValueScan::class, [$path]));
            }
        };
    }
}
