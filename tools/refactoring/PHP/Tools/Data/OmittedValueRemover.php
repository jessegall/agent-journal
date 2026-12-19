<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Data;

use Override;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\OmittedValueFinder;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\AllowsEveryFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what OmittedValueValidator finds: an item of ::from([...]) that gives a value what it gets when it is left out
 * goes, and so does a default of none, an empty list or false that nothing needs.
 */
final class OmittedValueRemover extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->removeValues(...), UnusedImportDropper::class];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    #[AllowsEveryFile('any file may build a Data')]
    private function removeValues(CodebaseTree $tree): void
    {
        $files = [];
        $facts = [];

        foreach ($tree->files() as $file) {
            $files[$file->path] = $file;

            $facts[$file->path] = OmittedValueFinder::factsIn($file->statements);
        }

        $finder = new OmittedValueFinder($facts);

        foreach ($finder->items() as [$path, $line, $value]) {
            self::removeItem($files[$path], $line, self::nameIn($value));
        }

        foreach ($finder->defaults() as [$path, $line, $value]) {
            self::removeDefault($files[$path], $line, self::nameIn($value));
        }
    }

    /**
     * Takes the value out of the array given to ::from(), or out of the builder chain that sets it.
     */
    private static function removeItem(TreeFile $file, int $line, string $name): void
    {
        foreach ($file->nodesOf(Array_::class) as $array) {
            $kept = array_filter($array->items, static fn (ArrayItem $item): bool => $item->getStartLine() !== $line
                || ! $item->key instanceof String_
                || $item->key->value !== $name);

            if (count($kept) < count($array->items)) {
                $array->items = array_values($kept);

                $file->markChanged();
            }
        }

        foreach ($file->nodesOf(MethodCall::class) as $call) {
            if ($call->name instanceof Identifier && $call->name->getStartLine() === $line && $call->name->toString() === $name) {
                $file->replace($call, $call->var);
            }
        }
    }

    /**
     * Takes the default of the constructor value away.
     */
    private static function removeDefault(TreeFile $file, int $line, string $name): void
    {
        foreach ($file->nodesOf(Param::class) as $parameter) {
            if ($parameter->getStartLine() === $line && $parameter->var instanceof Variable && $parameter->var->name === $name) {
                $parameter->default = null;

                $file->markChanged();
            }
        }
    }

    /**
     * The name of the value a finding names as Class::$value.
     */
    private static function nameIn(string $value): string
    {
        return explode('::$', $value)[1];
    }

    // ----------[ Tests ]----------

    /**
     * The items and defaults that say what a left-out value gets go, and the ones that are needed stay.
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
                        'items and defaults that say what a left-out value gets go, and the ones that are needed stay',
                        new OmittedValueRemover(),
                        [
                            'tests/Fixtures/RefactorTools/OmittedValues/LampData.php',
                            'tests/Fixtures/RefactorTools/OmittedValues/UpdateLampData.php',
                            'tests/Fixtures/RefactorTools/OmittedValues/UpdateLampCommand.php',
                            'tests/Fixtures/RefactorTools/OmittedValues/LampShop.php',
                        ],
                    ),
                ];
            }
        };
    }
}
