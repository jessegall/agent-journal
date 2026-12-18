<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Pages\ReloadSignalMethodValidator;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what ReloadSignalMethodValidator finds: a class whose invalidatedBy() returns a fixed list of classes gets
 * #[ReloadSignal(...)] with them and loses the method; an empty list loses the method alone. An invalidatedBy() that
 * filled a contract and works its list out, or a class that has the attribute already, is listed for a hand fix. Run as
 * php tools/refactor reload-signals [--apply].
 */
final class ReloadSignalWriter extends RefactorTool
{
    /**
     * The words of the files that can hold such a method.
     */
    private const array MENTIONS = [
        'function invalidatedBy',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeSignals(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * Moves the fixed list of every class's invalidatedBy() onto its attribute.
     */
    private function writeSignals(CodebaseTree $tree): void
    {
        foreach ($tree->files(self::MENTIONS) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                foreach (ReloadSignalMethodValidator::signalMethodsOf($class) as $method) {
                    self::writeSignalsOf($file, $class, $method);
                }
            }
        }
    }

    /**
     * Moves the method's fixed list onto the class and deletes the method, or lists the class for a hand fix.
     */
    private static function writeSignalsOf(TreeFile $file, Class_ $class, ClassMethod $method): void
    {
        $isFixed = ReloadSignalMethodValidator::returnsFixedList($method);
        $isMarked = self::hasAttribute($class->attrGroups, ReloadSignalMethodValidator::ATTRIBUTE);

        if ($isFixed && ! $isMarked) {
            self::mark($file, $class, ReloadSignalMethodValidator::signalNamesOf($method));

            $kept = array_filter($class->stmts, static fn (Stmt $member): bool => $member !== $method);

            $class->stmts = array_values($kept);

            $file->markChanged();

            return;
        }

        if ($isMarked || self::hasAttribute($method->attrGroups, Override::class)) {
            $location = "{$file->path}:{$method->getStartLine()}";

            fwrite(STDERR, "by hand: {$location}: {$class->name} names its reload signals in a method\n");
        }
    }

    /**
     * Puts #[ReloadSignal(...)] with the classes on the class; none for an empty list.
     *
     * @param  TreeFile  $file
     * @param  Class_  $class
     * @param  list<Name>  $signals
     * @return void
     */
    private static function mark(TreeFile $file, Class_ $class, array $signals): void
    {
        if ($signals === []) {
            return;
        }

        $file->import(ReloadSignalMethodValidator::ATTRIBUTE);

        $short = ClassNameText::shortName(ReloadSignalMethodValidator::ATTRIBUTE);
        $name = new Name($short, ['resolvedName' => new FullyQualified(ReloadSignalMethodValidator::ATTRIBUTE)]);
        $arguments = array_map(self::argumentOf(...), $signals);

        $class->attrGroups = [
            ...$class->attrGroups,
            new AttributeGroup([new Attribute($name, $arguments)]),
        ];
    }

    /**
     * The argument X::class for the class name, written as the list wrote it.
     */
    private static function argumentOf(Name $signal): Arg
    {
        $name = new Name($signal->toString(), ['resolvedName' => $signal->getAttribute('resolvedName', $signal)]);

        return new Arg(new ClassConstFetch($name, 'class'));
    }

    /**
     * Whether one of the attribute groups holds the attribute of the class name.
     *
     * @param  array<AttributeGroup>  $groups
     * @param  string  $attribute
     * @return bool
     */
    private static function hasAttribute(array $groups, string $attribute): bool
    {
        foreach ($groups as $group) {
            foreach ($group->attrs as $found) {
                if (CodebaseTree::resolvedNameOf($found->name) === $attribute) {
                    return true;
                }
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a model, a card and a choice source with a fixed list, one with an empty list and one that works its
     * list out.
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
                        'a fixed list moves onto #[ReloadSignal] and its method goes; a worked-out list is left',
                        new ReloadSignalWriter(),
                        [
                            'tests/Fixtures/RefactorTools/ReloadSignals/Lamp.php',
                            'tests/Fixtures/RefactorTools/ReloadSignals/LampCard.php',
                            'tests/Fixtures/RefactorTools/ReloadSignals/LampChoices.php',
                            'tests/Fixtures/RefactorTools/ReloadSignals/Shelf.php',
                            'tests/Fixtures/RefactorTools/ReloadSignals/LampCabinet.php',
                        ],
                    ),
                ];
            }
        };
    }
}
