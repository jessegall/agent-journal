<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\Expr\YieldFrom;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\MultilineStatementSpacer;

/**
 * A statement of several lines stands apart by a blank line above and below, unless it opens or closes its block; a
 * statement that yields keeps the yield spacing's own rule.
 *
 * @extends CodeValidator<string>
 */
final readonly class MultilineStatementSpacingValidator extends CodeValidator
{
    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'multiline-statement-spacing:1';
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (self::crowdedLinesIn($file->statements) as $line) {
            $faults[] = "{$line}\ta statement of several lines needs a blank line here";
        }

        return $faults;
    }

    #[Override]
    public function message(): string
    {
        return 'Set the statement apart by blank lines. Fix them all with php tools/refactor multiline-spacing --apply';
    }

    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new MultilineStatementSpacer();
    }

    /**
     * The lines a blank line goes above: the first line of each multi-line statement right below its sibling, and the
     * first line of each sibling right below a multi-line statement.
     *
     * @param  array<Node>  $statements
     * @return list<int>
     */
    public static function crowdedLinesIn(array $statements): array
    {
        $lines = [];

        foreach ([$statements, ...self::statementListsIn($statements)] as $list) {
            for ($position = 1; $position < count($list); $position++) {
                $previous = $list[$position - 1];
                $next = $list[$position];
                $isTouching = $previous instanceof Stmt && $next instanceof Stmt && self::firstLineOf($next) === $previous->getEndLine() + 1;
                $isSpaced = $isTouching && (self::isMultilineExpression($previous) || self::isMultilineExpression($next));

                if ($isSpaced) {
                    $lines[] = self::firstLineOf($next);
                }
            }
        }

        $lines = array_values(array_unique($lines));
        sort($lines);

        return $lines;
    }

    /**
     * Whether the statement is an expression or a return over several lines, with no yield in it.
     */
    private static function isMultilineExpression(Stmt $statement): bool
    {
        $isExpression = $statement instanceof Stmt\Expression || $statement instanceof Stmt\Return_;
        $finder = new NodeFinder();
        $yields = $isExpression ? $finder->findFirst($statement, static fn (Node $node): bool => $node instanceof Yield_ || $node instanceof YieldFrom) : null;

        return $isExpression && $yields === null && $statement->getStartLine() !== $statement->getEndLine();
    }

    /**
     * Every list of statements the nodes hold, at any depth.
     *
     * @param  array<Node>  $statements
     * @return list<list<Node>>
     */
    private static function statementListsIn(array $statements): array
    {
        $lists = [];

        foreach (NodeIndex::find($statements, static fn (Node $node): bool => true) as $node) {
            foreach ($node->getSubNodeNames() as $name) {
                $value = $node->$name;

                if (is_array($value) && $value !== [] && array_is_list($value) && $value[0] instanceof Stmt) {
                    $lists[] = $value;
                }
            }
        }

        return $lists;
    }

    /**
     * The first line of the statement, its comments included.
     */
    private static function firstLineOf(Stmt $statement): int
    {
        $comments = $statement->getComments();

        return $comments === [] ? $statement->getStartLine() : $comments[0]->getStartLine();
    }

    // ----------[ Tests ]----------

    /**
     * A multi-line statement touching its siblings is found above and below; one at the start of its block passes.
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
                        'a multi-line statement touching its siblings is found above and below',
                        ['tests/Fixtures/MultilineStatements/Basket.php'],
                        [
                            "18\ta statement of several lines needs a blank line here",
                            "22\ta statement of several lines needs a blank line here",
                        ],
                    ),
                ];
            }
        };
    }
}
