<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\Option;
use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\BooleanAnd;
use PhpParser\Node\Expr\BinaryOp\BooleanOr;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Do_;
use PhpParser\Node\Stmt\ElseIf_;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\TraitUse;
use PhpParser\Node\Stmt\While_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\EnumComparisonValidator;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;
use Tools\Refactoring\PHP\Support\ValuePresence;
use Tools\Refactoring\PHP\Support\ValuePresenceReader;

/**
 * Fixes what EnumComparisonValidator finds: every enum of the project uses ComparesSelf, a case compared with === or
 * !== becomes is() or isNot() on the other value, and in_array over cases becomes isOneOf() or isNotOneOf(). A value
 * that may be missing is asked through ?->, or becomes an Option that selects the case when the --list file names its
 * place as `<file>:<line>`. A value nothing is sure of stays and is listed:
 *   php tools/refactor compare-enums [--list=<file>] [--apply]
 */
final class EnumComparisonWriter extends RefactorTool implements ArgumentReceiver
{

    // ----------[ Steps ]----------

    /**
     * @param  list<string>  $missingValueLines  the "file:line" places whose value may be missing
     */
    public function __construct(private readonly array $missingValueLines = []) {}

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
        return [$this->useTrait(...), $this->compareCases(...)];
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
        $presences = new ValuePresenceReader($tree, new TypeFamilyIndex($tree));

        foreach ($tree->files(['===', '!==', 'in_array']) as $file) {
            foreach ($file->nodesOf(Expr::class) as $expression) {
                $this->rewrite($tree, $presences, $file, $expression);
            }
        }
    }

    /**
     * Puts the enum's method in the place of the comparison, when it compares cases of an enum of the project and what
     * is known of the value keeps the answer the same; else the comparison is listed.
     */
    private function rewrite(CodebaseTree $tree, ValuePresenceReader $presences, TreeFile $file, Expr $expression): void
    {
        $cases = EnumComparisonValidator::comparedCasesOf($expression);

        if ($cases === [] || ! $cases[0]->class instanceof Name || ! self::isEnumOfTree($tree, $cases[0])) {
            return;
        }

        $value = self::valueOf($expression, $cases[0]);
        $isListed = $this->isNullableAt($file, $expression);
        $presence = $presences->presenceOf($value, CodebaseTree::resolvedNameOf($cases[0]->class));

        if (! $isListed && $presence === ValuePresence::Unsure) {
            fwrite(STDERR, "by hand: {$file->path}:{$expression->getStartLine()}: the type of the compared value is not declared\n");

            return;
        }

        $isMissing = $isListed || $presence === ValuePresence::Missing;

        if ($expression instanceof FuncCall) {
            self::replaceInArray($file, $expression, $cases, $isMissing);

            return;
        }

        $isEqual = $expression instanceof Identical;

        if ($isListed) {
            $file->replace($expression, self::selectionOf($file, $value, $cases[0], $isEqual));
        } elseif ($isMissing) {
            $call = new NullsafeMethodCall($value, 'is', [new Arg($cases[0])]);

            $file->replace($expression, self::answerOf($call, $expression, $isEqual));
        } else {
            $file->replace($expression, new MethodCall($value, $isEqual ? 'is' : 'isNot', [new Arg($cases[0])]));
        }
    }

    /**
     * The value the comparison or the lookup compares with its cases.
     */
    private static function valueOf(Expr $expression, ClassConstFetch $case): Expr
    {
        if ($expression instanceof FuncCall) {
            return $expression->getArgs()[0]->value;
        }

        if ($expression->left === $case) {
            return $expression->right;
        }

        return $expression->left;
    }

    /**
     * The Option that selects the case, asked for what the comparison asked.
     */
    private static function selectionOf(TreeFile $file, Expr $value, ClassConstFetch $case, bool $isEqual): MethodCall
    {
        $file->import(Option::class);

        $option = new StaticCall(new Name('Option'), 'fromValue', [new Arg($value)]);
        $selected = new MethodCall($option, 'select', [new Arg($case)]);

        return new MethodCall($selected, $isEqual ? 'isDefined' : 'isEmpty');
    }

    /**
     * The yes or no of a call through ?->, which gives null for a missing value: as it stands where only its truth
     * counts, else held against true.
     *
     * @param  NullsafeMethodCall  $call
     * @param  Expr  $replaced  the expression the answer takes the place of
     * @param  bool  $isEqual  whether the answer is yes when the value is a case
     */
    private static function answerOf(NullsafeMethodCall $call, Expr $replaced, bool $isEqual): Expr
    {
        if (self::countsTruthOnly($replaced)) {
            if ($isEqual) {
                return $call;
            }

            return new BooleanNot($call);
        }

        $true = new ConstFetch(new Name('true'));

        if ($isEqual) {
            return new Identical($call, $true);
        }

        return new NotIdentical($call, $true);
    }

    /**
     * Whether the expression stands where only its truth is read: a condition, or beside !, && or ||.
     */
    private static function countsTruthOnly(Expr $expression): bool
    {
        $parent = $expression->getAttribute('parent');

        $isOperand = $parent instanceof BooleanNot || $parent instanceof BooleanAnd || $parent instanceof BooleanOr;

        $isStatement = $parent instanceof If_ || $parent instanceof ElseIf_ || $parent instanceof While_
            || $parent instanceof Do_;

        $isTernary = $parent instanceof Ternary && $parent->if !== null;

        return $isOperand || (($isStatement || $isTernary) && $parent->cond === $expression);
    }

    /**
     * Replaces in_array over cases, and the ! before it, with isOneOf() or isNotOneOf() on the looked up value.
     *
     * @param  TreeFile  $file
     * @param  FuncCall  $inArrayCall
     * @param  list<ClassConstFetch>  $cases
     * @param  bool  $isMissing
     */
    private static function replaceInArray(TreeFile $file, FuncCall $inArrayCall, array $cases, bool $isMissing): void
    {
        $value = $inArrayCall->getArgs()[0]->value;
        $arguments = array_map(self::argumentOf(...), $cases);
        $parent = $inArrayCall->getAttribute('parent');
        $isNegated = $parent instanceof BooleanNot;
        $replaced = $isNegated ? $parent : $inArrayCall;

        if ($isMissing) {
            $call = new NullsafeMethodCall($value, 'isOneOf', $arguments);

            $file->replace($replaced, self::answerOf($call, $replaced, ! $isNegated));

            return;
        }

        $file->replace($replaced, new MethodCall($value, $isNegated ? 'isNotOneOf' : 'isOneOf', $arguments));
    }

    /**
     * The case as an argument of the call.
     */
    private static function argumentOf(ClassConstFetch $case): Arg
    {
        return new Arg($case);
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
                    new ToolFixtureCase(
                        'a value that may be null is asked through ?->, and one of no declared type stays',
                        EnumComparisonWriter::fromArguments([]),
                        [
                            'tests/Fixtures/RefactorTools/EnumComparisons/Season.php',
                            'tests/Fixtures/RefactorTools/EnumComparisons/Pond.php',
                        ],
                    ),
                ];
            }
        };
    }
}
