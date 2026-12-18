<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BinaryOp\Equal;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\BinaryOp\NotEqual;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\OptionComparisonWriter;

/**
 * An Option compared with ==, ===, != or !==, or with assertEquals or assertSame, where whether it is empty is asked
 * of it: Option::isNone($value). Each fault is "line<TAB>comparison".
 *
 * @extends CodeValidator<string>
 */
final readonly class OptionComparisonValidator extends CodeValidator
{
    /**
     * The Option classes, the engine's and the library's, whose made values are compared.
     */
    private const array OPTION_CLASSES = [
        'App\Engine\Options\None',
        'App\Engine\Options\Some',
        'App\Engine\Options\Option',
        'PhpOption\None',
        'PhpOption\Some',
        'PhpOption\Option',
    ];

    /**
     * The assertions that compare two values.
     */
    private const array COMPARING_ASSERTIONS = [
        'assertEquals',
        'assertSame',
        'assertNotEquals',
        'assertNotSame',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'option-comparisons:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (self::comparisonsIn($file->statements) as $comparison) {
            $faults[] = "{$comparison->getStartLine()}\t".self::kindOf($comparison);
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Ask an Option whether it is empty, never compare it: Option::isNone($value), or $value->isEmpty() and '
            .'isDefined(). Rewrite them with php tools/refactor option-comparisons --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new OptionComparisonWriter();
    }

    /**
     * Each comparison of an Option the statements make: an operator or an assertion with a made Option on one side.
     *
     * @param  array<Node>  $statements
     * @return list<BinaryOp|MethodCall>
     */
    public static function comparisonsIn(array $statements): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($statements, BinaryOp::class) as $operation) {
            $isComparison = $operation instanceof Identical || $operation instanceof Equal
                || $operation instanceof NotIdentical || $operation instanceof NotEqual;

            if ($isComparison && (self::isMadeOption($operation->left) || self::isMadeOption($operation->right))) {
                $found[] = $operation;
            }
        }

        foreach (NodeIndex::findInstanceOf($statements, MethodCall::class) as $call) {
            $name = $call->name instanceof Identifier ? $call->name->toString() : '';
            $first = $call->isPartialFunctionApplication() ? null : ($call->getArgs()[0] ?? null);

            if (in_array($name, self::COMPARING_ASSERTIONS, true) && $first !== null && self::isMadeOption($first->value)) {
                $found[] = $call;
            }
        }

        return $found;
    }

    /**
     * Whether the expression makes an Option: new of an Option class, or one of its static makers.
     */
    public static function isMadeOption(Expr $expression): bool
    {
        $class = match (true) {
            $expression instanceof New_ => $expression->class,
            $expression instanceof StaticCall => $expression->class,
            default => null,
        };

        return $class instanceof Name && in_array(self::classNameOf($class), self::OPTION_CLASSES, true);
    }

    /**
     * Whether the expression makes an empty Option.
     */
    public static function isMadeNone(Expr $expression): bool
    {
        $class = match (true) {
            $expression instanceof New_ => $expression->class,
            $expression instanceof StaticCall => $expression->class,
            default => null,
        };

        return $class instanceof Name && str_ends_with(self::classNameOf($class), '\None');
    }

    /**
     * The full name of the class, by the name its import resolves to where the tree keeps one.
     */
    private static function classNameOf(Name $class): string
    {
        $resolved = $class->getAttribute('resolvedName');

        if ($resolved instanceof Name) {
            return $resolved->toString();
        }

        return $class->toString();
    }

    /**
     * The words of a fault: the operator or the assertion.
     */
    private static function kindOf(BinaryOp|MethodCall $comparison): string
    {
        if ($comparison instanceof MethodCall && $comparison->name instanceof Identifier) {
            return "{$comparison->name->toString()} of an Option";
        }

        return 'an Option compared with '.($comparison instanceof BinaryOp ? $comparison->getOperatorSigil() : '');
    }

    // ----------[ Tests ]----------

    /**
     * Options compared with operators or assertions are found; asking an Option is not.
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
                        'an Option compared with an operator or an assertion is found; asking it is not',
                        [
                            'tests/Fixtures/OptionComparisons/Lamp.php',
                        ],
                        [
                            "18\tan Option compared with ===",
                            "23\tan Option compared with !==",
                            "28\tassertEquals of an Option",
                        ],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
