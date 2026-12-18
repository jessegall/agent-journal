<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Data;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Data\HandBuiltValueValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\ReadsEveryFile;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what HandBuiltValueValidator finds: new XData(...) outside its class becomes XData::from([...]), each argument
 * keyed by the constructor parameter it fills, by its name or its place.
 */
final class ValueFromWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->buildWithFrom(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    #[ReadsEveryFile('it reads the family of every class to find the value classes')]
    private function buildWithFrom(CodebaseTree $tree): void
    {
        $parents = [];
        $buildable = [];
        $classes = [];

        foreach ($tree->files() as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                $name = $class->namespacedName?->toString();

                if ($name !== null) {
                    $classes[$name] = $class;
                }
            }

            foreach (HandBuiltValueValidator::classFactsIn($file->statements) as $fact) {
                $parents[$fact['name']] = $fact['parent'];

                $buildable[$fact['name']] = $fact['isBuildable'];
            }
        }

        $finder = new NodeFinder();

        foreach ($tree->files('new ') as $file) {
            foreach ($finder->findInstanceOf($file->statements, New_::class) as $new) {
                $target = $new->class instanceof Name ? $new->class->getAttribute('resolvedName', $new->class)->toString() : null;

                $isHandBuilt = $target !== null && ($buildable[$target] ?? false)
                    && HandBuiltValueValidator::isValueClass($target, $parents)
                    && HandBuiltValueValidator::classAround($new) !== $target && isset($classes[$target]);

                $items = $isHandBuilt ? self::keyedArguments($new, HandBuiltValueValidator::parameterNamesOf($classes[$target])) : null;

                if ($items === null) {
                    continue;
                }

                self::replace($new, new StaticCall(clone $new->class, 'from', [new Arg(new Array_($items, ['kind' => Array_::KIND_SHORT]))]));

                $file->markChanged();
            }
        }
    }

    /**
     * The arguments keyed by the parameters they fill; none when an argument spreads or fills no parameter.
     *
     * @param  New_  $new
     * @param  list<string>  $names
     * @return list<ArrayItem>|null
     */
    private static function keyedArguments(New_ $new, array $names): array|null
    {
        $items = [];

        foreach ($new->args as $position => $argument) {
            if (! $argument instanceof Arg || $argument->unpack) {
                return null;
            }

            $key = $argument->name?->toString() ?? ($names[$position] ?? null);

            if ($key === null) {
                return null;
            }

            $items[] = new ArrayItem($argument->value, new String_($key));
        }

        return $items;
    }

    /**
     * Puts the new node where the old one stood in its parent.
     */
    private static function replace(Node $old, Node $new): void
    {
        $parent = $old->getAttribute('parent');

        foreach ($parent->getSubNodeNames() as $property) {
            if ($old === $parent->$property) {
                $parent->$property = $new;
            }

            if (is_array($parent->$property)) {
                foreach ($parent->$property as $key => $child) {
                    if ($child === $old) {
                        $parent->$property[$key] = $new;
                    }
                }
            }
        }

        $new->setAttribute('parent', $parent);
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixtures: a hand-built value class is built with ::from().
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
                        'new XData(...) outside its class becomes XData::from([...]) keyed by the constructor',
                        new ValueFromWriter(),
                        [
                            'tests/Fixtures/RefactorTools/HandBuiltValues/Labels.php',
                        ],
                    ),
                ];
            }
        };
    }
}
