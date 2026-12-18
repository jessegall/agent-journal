<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use Override;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Domains\ReloadSignalWriter;

/**
 * A class that names the event groups an open page reloads it after in a method, invalidatedBy() returning a fixed list
 * of classes, where #[ReloadSignal(...)] on the class says it. A list worked out at run time is left. Each fault is
 * "line<TAB>Class names its reload signals in invalidatedBy()".
 *
 * @extends CodeValidator<string>
 */
final readonly class ReloadSignalMethodValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * The attribute that names a class's reload signals.
     */
    public const string ATTRIBUTE = 'App\Engine\Records\Attributes\ReloadSignal';

    /**
     * The method that named them before the attribute.
     */
    public const string METHOD = 'invalidatedBy';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'reload-signal-methods:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            foreach (self::signalMethodsOf($class) as $method) {
                if (self::returnsFixedList($method)) {
                    $faults[] = "{$method->getStartLine()}\t{$class->name} names its reload signals in invalidatedBy()";
                }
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
        return 'A class names its reload signals with #[ReloadSignal(...)], never in a method: '
            .'php tools/refactor reload-signals --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ReloadSignalWriter();
    }

    /**
     * Every invalidatedBy() of the class that takes no record: the method that names the class's reload signals.
     *
     * @param  Class_  $class
     * @return list<ClassMethod>
     */
    public static function signalMethodsOf(Class_ $class): array
    {
        return array_values(array_filter($class->getMethods(), self::isSignalMethod(...)));
    }

    /**
     * Whether the method's whole body returns a list of classes written out, such as [TaskEvent::class].
     */
    public static function returnsFixedList(ClassMethod $method): bool
    {
        $statements = $method->stmts ?? [];
        $return = $statements[0] ?? null;

        if (count($statements) !== 1 || ! $return instanceof Return_ || ! $return->expr instanceof Array_) {
            return false;
        }

        return array_all($return->expr->items, self::isClassName(...));
    }

    /**
     * The class names the method's fixed list holds, as written.
     *
     * @param  ClassMethod  $method
     * @return list<Name>
     */
    public static function signalNamesOf(ClassMethod $method): array
    {
        $return = $method->stmts[0] ?? null;
        $items = $return instanceof Return_ && $return->expr instanceof Array_ ? $return->expr->items : [];
        $names = [];

        foreach ($items as $item) {
            if ($item->value instanceof ClassConstFetch && $item->value->class instanceof Name) {
                $names[] = $item->value->class;
            }
        }

        return $names;
    }

    /**
     * Whether the method is invalidatedBy() without parameters.
     */
    private static function isSignalMethod(ClassMethod $method): bool
    {
        return $method->name->toString() === self::METHOD && $method->params === [];
    }

    /**
     * Whether the item is a class written out by its name, X::class, without a key.
     */
    private static function isClassName(ArrayItem $item): bool
    {
        $value = $item->value;

        return $item->key === null && ! $item->unpack && $value instanceof ClassConstFetch
            && $value->class instanceof Name && $value->name instanceof Identifier
            && $value->name->toLowerString() === 'class';
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'a fixed list in invalidatedBy() is found; a worked-out list and one taking a record are not',
                        [
                            'tests/Fixtures/ReloadSignals',
                        ],
                        [
                            "15\tLamp names its reload signals in invalidatedBy()",
                            "15\tLampChoices names its reload signals in invalidatedBy()",
                            "15\tShelf names its reload signals in invalidatedBy()",
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
