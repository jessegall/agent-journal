<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Const_;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\Expr\YieldFrom;
use PhpParser\Node\MatchArm;
use PhpParser\Node\Param;
use PhpParser\Node\PropertyItem;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A ternary or a yield from stands alone: the whole value of an assignment, a return, a yield, an array item or an
 * arrow function, never inside a larger expression such as an argument, the start of a chain or an operand.
 *
 * @extends CodeValidator<string>
 */
final readonly class StandaloneTernaryValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'standalone-ternary:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        $nodes = [
            ...NodeIndex::findInstanceOf($file->statements, Ternary::class),
            ...NodeIndex::findInstanceOf($file->statements, YieldFrom::class),
        ];

        foreach ($nodes as $node) {
            if (! self::standsAlone($node)) {
                $faults[] = "{$node->getStartLine()}\t".self::typeOf($node);
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Write the ternary or yield from as a local just before the statement, named for what it holds: list '
            .'each as <file>:<line> <name> and run php tools/refactor ternary-locals --list=<file> --apply.';
    }

    /**
     * Whether the expression is the whole value of the node it stands in, which a reader takes in at once.
     */
    public static function standsAlone(Expr $expression): bool
    {
        $parent = $expression->getAttribute('parent');

        return match (true) {
            $parent instanceof Expression, $parent instanceof Return_, $parent instanceof Const_,
            $parent instanceof PropertyItem, $parent instanceof Param => true,
            $parent instanceof Assign, $parent instanceof AssignOp => $parent->expr === $expression,
            $parent instanceof Yield_, $parent instanceof ArrayItem => $parent->value === $expression,
            $parent instanceof ArrowFunction => $parent->expr === $expression,
            $parent instanceof MatchArm => $parent->body === $expression,
            default => false,
        };
    }

    /**
     * What the expression is, as the finding names it.
     */
    private static function typeOf(Node $node): string
    {
        if ($node instanceof YieldFrom) {
            return 'a yield from';
        }

        return 'a ternary';
    }

    // ----------[ Tests ]----------

    /**
     * A ternary passed as an argument, starting a chain or used as an operand is found, and a yield from starting a
     * chain; one assigned, returned or yielded whole passes.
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
                        'a ternary or yield from inside a larger expression is found, one standing alone passes',
                        [
                            'tests/Fixtures/StandaloneTernaries/Greeting.php',
                        ],
                        [
                            "19\ta ternary",
                            "27\ta ternary",
                            "35\ta ternary",
                            "45\ta yield from",
                        ],
                    ),
                ];
            }
        };
    }
}
