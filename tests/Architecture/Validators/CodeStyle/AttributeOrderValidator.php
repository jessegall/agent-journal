<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\AttributeGroup;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\AttributeOrderWriter;

/**
 * Attributes stacked on one declaration, each group on its own line, stand shortest first.
 *
 * @phpstan-type AttributeRun array{start: int, end: int, line: int, ordered: string}
 *
 * @extends CodeValidator<string>
 */
final readonly class AttributeOrderValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'attribute-order:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (self::unorderedRunsIn($file->statements, $file->code) as $run) {
            $faults[] = "{$run['line']}\tattributes not shortest first";
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Stack the attributes shortest first. Fix them all with php tools/refactor attribute-order --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new AttributeOrderWriter();
    }

    /**
     * Each run of stacked attribute groups not shortest first, with its span in the code and its text in order.
     *
     * @param  array<Node>  $statements
     * @param  string  $code
     * @return list<AttributeRun>
     */
    public static function unorderedRunsIn(array $statements, string $code): array
    {
        $runs = [];
        $holders = NodeIndex::find($statements, static fn (Node $node): bool => count(self::groupsOf($node)) > 1);

        foreach ($holders as $holder) {
            foreach (self::runsOf(self::groupsOf($holder)) as $run) {
                $ordered = self::orderedTextOf($run, $code);
                $start = $run[0]->getStartFilePos();
                $end = $run[count($run) - 1]->getEndFilePos() + 1;

                if ($ordered !== substr($code, $start, $end - $start)) {
                    $runs[] = [
                        'start' => $start,
                        'end' => $end,
                        'line' => $run[0]->getStartLine(),
                        'ordered' => $ordered,
                    ];
                }
            }
        }

        return $runs;
    }

    /**
     * The attribute groups the node holds.
     *
     * @param  Node  $holder
     * @return list<AttributeGroup>
     */
    public static function groupsOf(Node $holder): array
    {
        $holdsGroups = $holder instanceof Node\Stmt\ClassLike || $holder instanceof Node\Stmt\ClassMethod
            || $holder instanceof Node\Stmt\Property || $holder instanceof Node\Param || $holder instanceof Node\Stmt\ClassConst
            || $holder instanceof Node\Stmt\Function_ || $holder instanceof Node\Stmt\EnumCase
            || $holder instanceof Node\Expr\Closure || $holder instanceof Node\Expr\ArrowFunction;

        if ($holdsGroups) {
            return array_values($holder->attrGroups);
        }

        return [];
    }

    /**
     * The runs of groups that each stand on the line after the one before, two or more each.
     *
     * @param  list<AttributeGroup>  $groups
     * @return list<list<AttributeGroup>>
     */
    private static function runsOf(array $groups): array
    {
        $runs = [];
        $run = [];

        foreach ($groups as $group) {
            $previous = $run[count($run) - 1] ?? null;

            if ($previous !== null && $group->getStartLine() !== $previous->getEndLine() + 1) {
                $runs[] = $run;

                $run = [];
            }

            $run[] = $group;
        }

        $runs[] = $run;

        return array_values(array_filter($runs, static fn (array $each): bool => count($each) > 1));
    }

    /**
     * The run's text with its groups shortest first and the line breaks between them kept.
     *
     * @param  list<AttributeGroup>  $run
     * @param  string  $code
     * @return string
     */
    private static function orderedTextOf(array $run, string $code): string
    {
        $texts = array_map(static fn (AttributeGroup $group): string => self::textOf($group, $code), $run);
        $separators = [];

        for ($position = 1; $position < count($run); $position++) {
            $from = $run[$position - 1]->getEndFilePos() + 1;

            $separators[] = substr($code, $from, $run[$position]->getStartFilePos() - $from);
        }

        $ordered = $texts;

        usort($ordered, static fn (string $first, string $second): int => self::lengthOf($first) <=> self::lengthOf($second));

        $text = '';

        foreach ($ordered as $position => $group) {
            $text .= $group.($separators[$position] ?? '');
        }

        return $text;
    }

    /**
     * The group's text as the code holds it.
     */
    private static function textOf(AttributeGroup $group, string $code): string
    {
        return substr($code, $group->getStartFilePos(), $group->getEndFilePos() - $group->getStartFilePos() + 1);
    }

    /**
     * The group's length as one line, its line breaks and their indentation left out.
     */
    private static function lengthOf(string $text): int
    {
        return strlen((string) preg_replace('/\s*\R\s*/', '', $text));
    }

    // ----------[ Tests ]----------

    /**
     * Stacked attributes longest first are found; ones shortest first, or on one line, pass.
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
                        'stacked attributes longest first are found, shortest first passes',
                        [
                            'tests/Fixtures/AttributeOrders/Mark.php',
                        ],
                        [
                            "12\tattributes not shortest first",
                        ],
                    ),
                ];
            }
        };
    }
}
