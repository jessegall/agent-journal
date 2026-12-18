<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use App\Casts\OptionCast;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\OptionValueWriter;

/**
 * A value wrapped in an Option by hand where it is given to an Option: a model's OptionCast column set to
 * new Some(...), Some::create(...), None::create() or Option::fromValue(...), or such a value in the array a Data is made from. The cast
 * wraps a plain value itself, null as None. Each fault is "line<TAB>key is given a wrapped value".
 *
 * @extends CodeValidator<string>
 */
final readonly class WrappedOptionValueValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'wrapped-option-value:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (self::wrapsIn($file->statements) as $key => $wraps) {
            foreach ($wraps as $wrap) {
                $faults[] = "{$wrap->getStartLine()}\t{$key} is given a wrapped value";
            }
        }

        sort($faults, SORT_NATURAL);

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'An Option column or Data property takes the plain value and wraps it itself, null as None: give the value, '
            .'not new Some(...), Some::create(...), None::create() or Option::fromValue(...). Fix them all with php tools/refactor '
            .'option-values --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new OptionValueWriter();
    }

    /**
     * The wrapped values given to an Option, by the column or array key they are given to.
     *
     * @param  array<Node>  $statements
     * @return array<string, list<Expr>>
     */
    public static function wrapsIn(array $statements): array
    {
        $wraps = [];

        foreach (NodeIndex::findInstanceOf($statements, Class_::class) as $class) {
            $columns = self::optionColumnsOf($class);

            foreach (NodeIndex::findInstanceOf([$class], Assign::class) as $assign) {
                $column = $assign->var instanceof PropertyFetch && $assign->var->name instanceof Identifier
                    ? $assign->var->name->toString()
                    : '';

                if (in_array($column, $columns, true) && self::isWrap($assign->expr)) {
                    $wraps[$column][] = $assign->expr;
                }
            }
        }

        foreach (NodeIndex::findInstanceOf($statements, StaticCall::class) as $from) {
            foreach (self::dataInputOf($from) as $key => $value) {
                $wraps[$key][] = $value;
            }
        }

        return $wraps;
    }

    /**
     * The plain value a wrap holds; none for None::create(), which stands for null.
     */
    public static function plainValueOf(Expr $wrap): Expr|null
    {
        if ($wrap instanceof New_ || $wrap instanceof StaticCall) {
            return $wrap->getArgs()[0]->value ?? null;
        }

        return null;
    }

    /**
     * The columns the model's casts() gives OptionCast, with or without the class it holds.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    public static function optionColumnsOf(Class_ $class): array
    {
        $casts = $class->getMethod('casts');
        $columns = [];

        foreach (NodeIndex::findInstanceOf($casts->stmts ?? [], Return_::class) as $return) {
            if (! $return->expr instanceof Array_) {
                continue;
            }

            foreach ($return->expr->items as $item) {
                if (self::isOptionCast(self::leftmostOf($item->value)) && $item->key instanceof String_) {
                    $columns[] = $item->key->value;
                }
            }
        }

        return $columns;
    }

    /**
     * The wrapped values of the array a Data is made from with ::from([...]), by their keys.
     *
     * @param  StaticCall  $from
     * @return array<string, Expr>
     */
    private static function dataInputOf(StaticCall $from): array
    {
        $isFrom = $from->name instanceof Identifier && $from->name->toString() === 'from' && ! $from->isPartialFunctionApplication();
        $input = $isFrom ? ($from->getArgs()[0]->value ?? null) : null;
        $values = [];

        if (! $input instanceof Array_) {
            return [];
        }

        foreach ($input->items as $item) {
            if ($item->key instanceof String_ && self::isWrap($item->value)) {
                $values[$item->key->value] = $item->value;
            }
        }

        return $values;
    }

    /**
     * Whether the expression wraps a value in an Option: new Some(x), Some::create(x), None::create() or
     * Option::fromValue(x).
     */
    private static function isWrap(Expr $value): bool
    {
        if ($value instanceof New_) {
            return $value->class instanceof Name && $value->class->getLast() === 'Some' && count($value->args) === 1;
        }

        if (! $value instanceof StaticCall || ! $value->class instanceof Name || ! $value->name instanceof Identifier) {
            return false;
        }

        $call = $value->class->getLast().'::'.$value->name->toString();

        $wrapsOne = in_array($call, ['Option::fromValue', 'Some::create'], true) && count($value->args) === 1;

        return $call === 'None::create' || $wrapsOne;
    }

    /**
     * The first part of a joined string, or the expression itself.
     */
    private static function leftmostOf(Expr $value): Expr
    {
        while ($value instanceof Concat) {
            $value = $value->left;
        }

        return $value;
    }

    /**
     * Whether the expression names OptionCast's class.
     */
    private static function isOptionCast(Expr $cast): bool
    {
        return $cast instanceof ClassConstFetch && $cast->class instanceof Name && $cast->class->getLast() === class_basename(OptionCast::class);
    }

    // ----------[ Tests ]----------

    /**
     * A wrapped value given to an Option column or a Data's input is found; a wrap returned or given elsewhere is not.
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
                        'a wrap set on an Option column or put in a Data input is found; one returned or set on a plain column is not',
                        [
                            'tests/Fixtures/WrappedOptionValues',
                        ],
                        [
                            "25\tlabel is given a wrapped value",
                            "26\tclosed_at is given a wrapped value",
                            "27\tnote is given a wrapped value",
                            "39\tlabel is given a wrapped value",
                            "40\troom is given a wrapped value",
                        ],
                    ),
                ];
            }
        };
    }
}
