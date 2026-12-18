<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use App\Engine\Domains\Concerns\ComparesSelf;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\TraitUse;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\EnumComparisonWriter;

/**
 * An enum that does not use ComparesSelf, and an enum case compared with === or !== or looked up with in_array
 * instead of is(), isNot(), isOneOf() or isNotOneOf(). Each fault is "path:line<TAB>what is wrong".
 *
 * @phpstan-type Fact array{
 *     type: 'enum'|'comparison',
 *     class: string,
 *     isFine: bool,
 *     location: string,
 * }
 *
 * @extends CodeValidator<Fact>
 */
final readonly class EnumComparisonValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'enum-comparisons:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = ltrim(substr($file->path, strlen(base_path())), '/');
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Enum_::class) as $enum) {
            $name = $enum->namespacedName?->toString() ?? '';

            $facts[] = self::fact('enum', $name, self::usesComparesSelf($enum), "{$relative}:{$enum->getStartLine()}");
        }

        foreach (NodeIndex::findInstanceOf($file->statements, Expr::class) as $expression) {
            foreach (self::comparedCasesOf($expression) as $case) {
                $class = $case->class instanceof Name ? DomainDependencyReader::fullNameOf($case->class) : '';

                $facts[] = self::fact('comparison', $class, false, "{$relative}:{$expression->getStartLine()}");
            }
        }

        return $facts;
    }

    /**
     * @param  array<string, list<Fact>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $enums = [];

        foreach ($all as $fact) {
            if ($fact['type'] === 'enum') {
                $enums[$fact['class']] = true;
            }
        }

        $faults = [];

        foreach ($all as $fact) {
            if ($fact['type'] === 'enum' && ! $fact['isFine']) {
                $faults[] = "{$fact['location']}\t{$fact['class']} does not use ComparesSelf";
            }

            if ($fact['type'] === 'comparison' && isset($enums[$fact['class']])) {
                $faults[] = "{$fact['location']}\ta case of {$fact['class']} is compared without is(), isNot(), isOneOf() or isNotOneOf()";
            }
        }

        $unique = array_values(array_unique($faults));

        sort($unique);

        return $unique;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Give every enum the trait ComparesSelf and compare its cases with it: php tools/refactor compare-enums --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return EnumComparisonWriter::fromArguments([]);
    }

    /**
     * The cases the expression compares with === or !==, or looks up with in_array; the fetch of each case, which may be
     * of a class that is not an enum.
     *
     * @param  Node  $expression
     * @return list<ClassConstFetch>
     */
    public static function comparedCasesOf(Node $expression): array
    {
        if ($expression instanceof Identical || $expression instanceof NotIdentical) {
            return array_values(array_filter([self::caseOf($expression->left), self::caseOf($expression->right)]));
        }

        if ($expression instanceof FuncCall) {
            return self::listedCasesOf($expression);
        }

        return [];
    }

    /**
     * The cases an in_array call looks the value up in, when its list holds only case fetches; none for any other call.
     *
     * @param  FuncCall  $call
     * @return list<ClassConstFetch>
     */
    public static function listedCasesOf(FuncCall $call): array
    {
        $isInArray = $call->name instanceof Name && $call->name->toLowerString() === 'in_array' && ! $call->isPartialFunctionApplication();

        if (! $isInArray) {
            return [];
        }

        $list = $call->getArgs()[1]->value ?? null;

        if (! $list instanceof Array_ || $list->items === []) {
            return [];
        }

        $cases = [];

        foreach ($list->items as $item) {
            $case = self::caseOf($item->value);

            if ($case === null) {
                return [];
            }

            $cases[] = $case;
        }

        return $cases;
    }

    /**
     * The expression as the fetch of a case: a class name and a name in camel case, never a constant or ::class.
     */
    public static function caseOf(Expr $expression): ClassConstFetch|null
    {
        $isFetch = $expression instanceof ClassConstFetch && $expression->class instanceof Name && $expression->name instanceof Identifier;

        if (! $isFetch) {
            return null;
        }

        $name = $expression->name->toString();
        $isCaseName = $name !== 'class' && strtoupper($name) !== $name;

        if ($isCaseName) {
            return $expression;
        }

        return null;
    }

    /**
     * Whether the enum uses the trait ComparesSelf.
     */
    private static function usesComparesSelf(Enum_ $enum): bool
    {
        foreach ($enum->stmts as $statement) {
            if (! $statement instanceof TraitUse) {
                continue;
            }

            foreach ($statement->traits as $trait) {
                if (DomainDependencyReader::fullNameOf($trait) === ComparesSelf::class) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  'enum'|'comparison'  $type
     * @param  string  $class
     * @param  bool  $isFine
     * @param  string  $location
     * @return Fact
     */
    private static function fact(string $type, string $class, bool $isFine, string $location): array
    {
        return [
            'type' => $type,
            'class' => $class,
            'isFine' => $isFine,
            'location' => $location,
        ];
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                        'an enum without ComparesSelf and its cases compared with ===, !== or in_array are found; is() and a constant are kept',
                        [
                            'tests/Fixtures/EnumComparisonValidator',
                        ],
                        [
                            "tests/Fixtures/EnumComparisonValidator/Lamp.php:13\ta case of Tests\\Fixtures\\EnumComparisonValidator\\Shade is compared without is(), isNot(), isOneOf() or isNotOneOf()",
                            "tests/Fixtures/EnumComparisonValidator/Lamp.php:14\ta case of Tests\\Fixtures\\EnumComparisonValidator\\Shade is compared without is(), isNot(), isOneOf() or isNotOneOf()",
                            "tests/Fixtures/EnumComparisonValidator/Lamp.php:15\ta case of Tests\\Fixtures\\EnumComparisonValidator\\Shade is compared without is(), isNot(), isOneOf() or isNotOneOf()",
                            "tests/Fixtures/EnumComparisonValidator/Light.php:7\tTests\\Fixtures\\EnumComparisonValidator\\Light does not use ComparesSelf",
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
