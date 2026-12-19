<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\Option;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\TraitUse;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\EnumComparisonValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what EnumComparisonValidator finds: every enum of the project uses ComparesSelf, a case compared with === or
 * !== becomes is() or isNot() on the other value, and in_array over cases becomes isOneOf() or isNotOneOf(). A value
 * that may be missing, named in the --list file as `<file>:<line>`, becomes an Option that selects the case:
 *   php tools/refactor compare-enums [--list=<file>] [--apply]
 */
final class EnumComparisonWriter extends RefactorTool implements ArgumentReceiver
{

    // ----------[ Steps ]----------

    /**
     * @param  list<string>  $missingValueLines  the "file:line" places whose value may be missing
     */
    public function __construct(private readonly array $missingValueLines) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $lines = array_values(array_filter(array_map(trim(...), $arguments)));

        return new self($lines);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->useTrait(...),
            $this->compareCases(...),
        ];
    }

    /**
     * Gives every enum of the tree the trait ComparesSelf.
     */
    private function useTrait(CodebaseTree $tree): void
    {
        foreach ($tree->files('enum') as $file) {
            foreach ($file->nodesOf(Enum_::class) as $enum) {
                if (! self::usesTrait($enum)) {
                    array_unshift($enum->stmts, new TraitUse([new Name('ComparesSelf')]));

                    $file->import(ComparesSelf::class);

                    $file->markChanged();
                }
            }
        }
    }

    /**
     * Rewrites every comparison of an enum case in the tree to the enum's own methods.
     */
    private function compareCases(CodebaseTree $tree): void
    {
        foreach ($tree->files(['===', '!==', 'in_array']) as $file) {
            foreach ($file->nodesOf(Expr::class) as $expression) {
                $this->rewrite($tree, $file, $expression);
            }
        }
    }

    /**
     * Puts the enum's method in the place of the comparison, when it compares cases of an enum of the project.
     */
    private function rewrite(CodebaseTree $tree, TreeFile $file, Expr $expression): void
    {
        $cases = EnumComparisonValidator::comparedCasesOf($expression);

        if ($cases === [] || ! self::isEnumOfTree($tree, $cases[0])) {
            return;
        }

        if ($expression instanceof Identical || $expression instanceof NotIdentical) {
            $file->replace($expression, self::callOfComparison($file, $expression, $cases[0], $this->isNullable($file, $expression)));

            return;
        }

        if ($expression instanceof FuncCall) {
            $this->replaceInArray($file, $expression, $cases, $this->isNullable($file, $expression));
        }
    }

    /**
     * Whether it is nullable.
     */
    private function isNullable(TreeFile $file, Expr $expression): bool
    {
        return $this->isNullableAt($file, $expression) || self::readsNullsafe($expression);
    }

    /**
     * The is() or isNot() call that compares the same values as the comparison; a value that may be missing becomes an
     * Option that selects the case.
     */
    private static function callOfComparison(
        TreeFile $file,
        Identical|NotIdentical $comparison,
        ClassConstFetch $case,
        bool $isNullable,
    ): MethodCall {
        $method = $comparison instanceof Identical ? 'is' : 'isNot';
        $other = $comparison->left === $case ? $comparison->right : $comparison->left;

        if ($isNullable) {
            $file->import(Option::class);

            $option = new StaticCall(new Name('Option'), 'fromValue', [new Arg($other)]);
            $selected = new MethodCall($option, 'select', [new Arg($case)]);

            return new MethodCall($selected, $method === 'is' ? 'isDefined' : 'isEmpty');
        }

        return new MethodCall($other, $method, [new Arg($case)]);
    }

    /**
     * Replaces in_array over cases, and the ! before it, with isOneOf() or isNotOneOf() on the looked up value.
     *
     * @param  TreeFile  $file
     * @param  FuncCall  $inArrayCall
     * @param  list<ClassConstFetch>  $cases
     * @param  bool  $isNullable
     */
    private function replaceInArray(TreeFile $file, FuncCall $inArrayCall, array $cases, bool $isNullable): void
    {
        $value = $inArrayCall->getArgs()[0]->value;
        $arguments = array_map(self::argumentOf(...), $cases);
        $parent = $inArrayCall->getAttribute('parent');
        $isNegated = $parent instanceof BooleanNot;

        if ($isNullable) {
            $call = new NullsafeMethodCall($value, 'isOneOf', $arguments);

            $file->replace($inArrayCall, $call);

            return;
        }

        if ($isNegated) {
            $file->replace($parent, new MethodCall($value, 'isNotOneOf', $arguments));

            return;
        }

        $file->replace($inArrayCall, new MethodCall($value, 'isOneOf', $arguments));
    }

    /**
     * The case as an argument of the call.
     */
    private static function argumentOf(ClassConstFetch $case): Arg
    {
        return new Arg($case);
    }

    /**
     * Whether the comparison reads a value through ?->, which is null when the object is missing.
     */
    private static function readsNullsafe(Expr $expression): bool
    {
        return NodeIndex::findFirst([$expression], self::isNullsafe(...)) !== null;
    }

    /**
     * Whether the node reads a property or calls a method through ?->.
     */
    private static function isNullsafe(Node $node): bool
    {
        return $node instanceof NullsafePropertyFetch || $node instanceof NullsafeMethodCall;
    }

    /**
     * Whether the --list file names the place of the comparison, whose value may be missing.
     */
    private function isNullableAt(TreeFile $file, Expr $expression): bool
    {
        foreach ($this->missingValueLines as $location) {
            [$path, $line] = explode(':', $location) + [1 => '0'];

            if (str_ends_with($file->path, $path) && (int) $line === $expression->getStartLine()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the case belongs to an enum the tree declares.
     */
    private static function isEnumOfTree(CodebaseTree $tree, ClassConstFetch $case): bool
    {
        if (! $case->class instanceof Name) {
            return false;
        }

        $class = CodebaseTree::resolvedNameOf($case->class);

        return $tree->classDeclaration($class) instanceof Enum_;
    }

    /**
     * Whether the enum already uses ComparesSelf.
     */
    private static function usesTrait(Enum_ $enum): bool
    {
        foreach ($enum->stmts as $statement) {
            if (! $statement instanceof TraitUse) {
                continue;
            }

            foreach ($statement->traits as $trait) {
                if (CodebaseTree::resolvedNameOf($trait) === ComparesSelf::class) {
                    return true;
                }
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * Every enum gets the trait, and its compared cases go through it; a value that may be missing becomes an Option.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'an enum gets ComparesSelf, === and !== become is() and isNot(), in_array becomes isOneOf() or isNotOneOf(), a value that may be missing becomes an Option that selects the case, and a constant stays',
                        EnumComparisonWriter::fromArguments([
                            'tests/Fixtures/RefactorTools/EnumComparisons/Garden.php:17',
                        ]),
                        [
                            'tests/Fixtures/RefactorTools/EnumComparisons/Season.php',
                            'tests/Fixtures/RefactorTools/EnumComparisons/Garden.php',
                        ],
                    ),
                ];
            }
        };
    }
}
