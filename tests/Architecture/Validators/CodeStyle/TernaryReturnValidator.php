<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\TernaryReturnWriter;

/**
 * A return of a full ternary is an if that returns the first branch early and a plain return of the other; a ternary
 * holding a closure is left as written.
 *
 * @extends CodeValidator<string>
 */
final readonly class TernaryReturnValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'ternary-return:1';
    }

    /**
     * The code and its tools.
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('app'),
            ...self::domainCode(),
            base_path('tools'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (self::ternaryReturnsIn($file->statements) as $return) {
            $faults[] = "{$return->getStartLine()}\ta return of a ternary";
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Return the first branch early in an if. Fix them all with php tools/refactor ternary-returns --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new TernaryReturnWriter();
    }

    /**
     * Each return of a full ternary with no closure in it.
     *
     * @param  array<Node>  $statements
     * @return list<Return_>
     */
    public static function ternaryReturnsIn(array $statements): array
    {
        $returns = [];

        foreach (NodeIndex::findInstanceOf($statements, Return_::class) as $return) {
            if (self::isTernaryReturn($return)) {
                $returns[] = $return;
            }
        }

        return $returns;
    }

    /**
     * Whether the return hands back a full ternary with no closure in it.
     */
    public static function isTernaryReturn(Return_ $return): bool
    {
        $value = $return->expr;
        $isFull = $value instanceof Ternary && $value->if !== null;
        $finder = new NodeFinder();

        return $isFull && $finder->findFirst($value, static fn (Node $node): bool => $node instanceof Closure || $node instanceof ArrowFunction) === null;
    }

    // ----------[ Tests ]----------

    /**
     * A return of a ternary is found; a short ternary, or one holding a closure, passes.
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
                        'a return of a ternary is found, a short ternary or one with a closure passes',
                        [
                            'tests/Fixtures/TernaryReturns/Picker.php',
                        ],
                        [
                            "17\ta return of a ternary",
                            "25\ta return of a ternary",
                        ],
                    ),
                ];
            }
        };
    }
}
