<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Data;

use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Data\BuildableValueValidator;
use Tests\Architecture\Validators\Data\HandBuiltValueValidator;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\SetterFit;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TreeTypeReader;
use Tools\Refactoring\PHP\Support\TreeValueTypeReader;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Fixes what BuildableValueValidator finds: marks each value class built with ten or more values #[Buildable] and
 * rewrites each such ::from([...]) into the builder chain, X::builder()->title($title)->...->build(). Run data-builder
 * after it in the same line, so the builders exist. A class ::from() reads under other names than its properties stays,
 * and so does a build with an argument a setter may refuse, which the tool names.
 */
final class BuildableValueWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->rewriteBuilds(...)];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function rewriteBuilds(CodebaseTree $tree): void
    {
        $families = new TypeFamilyIndex($tree);
        $fit = new SetterFit($tree, $families, new TreeValueTypeReader($tree, $families));

        foreach ($tree->files(['::from(']) as $file) {
            foreach ($file->nodesOf(StaticCall::class) as $call) {
                $count = BuildableValueValidator::keyedValueCountOf($call);
                $name = $count >= BuildableValueValidator::MINIMUM_VALUES ? BuildableValueValidator::classNameOf($call) : null;

                if ($name === null) {
                    continue;
                }

                $local = self::declarationIn($file, $name);
                $class = $local ?? $tree->classDeclaration($name);
                $declaringFile = $local === null ? $tree->declaringFileOf($name) : $file;

                if ($class instanceof Class_ && $declaringFile !== null && self::isBuildableValue($tree, $class)) {
                    self::mark($declaringFile, $class);

                    $unfit = self::unfitValuesOf($fit, $class, $call);

                    if ($unfit === []) {
                        $file->replace($call, self::builderChainOf($call));
                    } else {
                        self::note($file, $call, $unfit);
                    }
                }
            }
        }
    }

    /**
     * The names of the values the call hands over that their setter may refuse.
     *
     * @return list<string>
     */
    private static function unfitValuesOf(SetterFit $fit, Class_ $class, StaticCall $call): array
    {
        $array = $call->args[0]->value ?? null;
        $items = $array instanceof Array_ ? $array->items : [];
        $unfit = [];

        foreach ($class->getMethod('__construct')->params ?? [] as $parameter) {
            foreach ($items as $item) {
                $isValue = $item->key instanceof String_ && TreeTypeReader::isVariableNamed($parameter->var, $item->key->value);

                if ($isValue && ! $fit->fits($class, $item->key->value, $parameter, $item->value)) {
                    $unfit[] = $item->key->value;
                }
            }
        }

        return $unfit;
    }

    /**
     * Names a build that stays as it is.
     *
     * @param  list<string>  $unfit
     */
    private static function note(TreeFile $file, StaticCall $call, array $unfit): void
    {
        $values = implode(', ', $unfit);

        fwrite(STDERR, "by hand: {$file->path}:{$call->getStartLine()}: not known to fit the setter: {$values}\n");
    }

    /**
     * The file's own declaration of the class; none when another file declares it.
     */
    private static function declarationIn(TreeFile $file, string $name): Class_|null
    {
        foreach ($file->nodesOf(Class_::class) as $class) {
            if ($class->namespacedName?->toString() === $name) {
                return $class;
            }
        }

        return null;
    }

    /**
     * Whether the class is a value class that ::from() fills by its property names.
     */
    private static function isBuildableValue(CodebaseTree $tree, Class_ $class): bool
    {
        if (! BuildableValueValidator::fillsByName($class)) {
            return false;
        }

        for ($current = $class; $current instanceof Class_ && $current->extends !== null;) {
            $parent = CodebaseTree::resolvedNameOf($current->extends);

            if (in_array($parent, HandBuiltValueValidator::BASES, true)) {
                return true;
            }

            $current = $tree->classDeclaration($parent);
        }

        return false;
    }

    /**
     * Marks the class #[Buildable] when it is not yet.
     */
    private static function mark(TreeFile $file, Class_ $class): void
    {
        if (BuildableValueValidator::isMarked($class)) {
            return;
        }

        $file->import(BuildableValueValidator::ATTRIBUTE);

        $class->attrGroups = [
            ...$class->attrGroups,
            new AttributeGroup([
                new Attribute(new Name(ClassNameText::shortName(BuildableValueValidator::ATTRIBUTE), [
                    'resolvedName' => new FullyQualified(BuildableValueValidator::ATTRIBUTE),
                ])),
            ]),
        ];

        $file->markChanged();
    }

    /**
     * The builder chain that sets each value of the call's array, then builds.
     */
    private static function builderChainOf(StaticCall $call): Expr
    {
        $array = $call->args[0]->value ?? null;
        $chain = new StaticCall($call->class, 'builder');

        foreach ($array instanceof Array_ ? $array->items : [] as $item) {
            if ($item->key instanceof String_) {
                $chain = new MethodCall($chain, $item->key->value, [new Arg($item->value)]);
            }
        }

        return new MethodCall($chain, 'build');
    }

    // ----------[ Tests ]----------

    /**
     * A build of ten values marks its class and goes through the builder.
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
                        'a build of ten values marks its class and goes through the builder',
                        new BuildableValueWriter(),
                        [
                            'tests/Fixtures/RefactorTools/BuildableValues/BookData.php',
                            'tests/Fixtures/RefactorTools/BuildableValues/Shelf.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a build stays when a list setter gets an array of no stated type, or a text setter a wrapped __()',
                        new BuildableValueWriter(),
                        [
                            'tests/Fixtures/RefactorTools/BuildableSetters/PlanData.php',
                            'tests/Fixtures/RefactorTools/BuildableSetters/Result.php',
                            'tests/Fixtures/RefactorTools/BuildableSetters/Planner.php',
                        ],
                    ),
                ];
            }
        };
    }
}
