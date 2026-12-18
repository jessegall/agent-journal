<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Models\LooseValueOrderValidator;
use Tools\Refactoring\PHP\Support\ArgumentReorderer;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\MethodCallIndex;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeMethod;
use Tools\Refactoring\PHP\Support\TreeNodeIndex;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Fixes what LooseValueOrderValidator finds: moves the loose values of a model's public method to just after its Data,
 * with the arguments of every call. A method with a call it cannot follow is listed on the error output and left.
 * Takes no arguments.
 */
final class LooseValueMover extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->moveLooseValues(...),
        ];
    }

    /**
     * Reorders every public model method that takes a loose value before its Data, and its calls.
     */
    private function moveLooseValues(CodebaseTree $tree): void
    {
        $types = new TypeFamilyIndex($tree);
        $methods = [];
        $orders = [];

        foreach ($tree->files('Data $') as $file) {
            foreach (LooseValueOrderValidator::unorderedIn($file->statements, $types->isBelow(...)) as [$model, $node, $order]) {
                $method = new TreeMethod($file, $model, (string) $model->namespacedName, $node);

                $methods[] = $method;

                $orders[$method->target()] = $order;
            }
        }

        if ($methods === []) {
            return;
        }

        $calls = MethodCallIndex::of($tree, $methods, TreeNodeIndex::of($tree, MethodCallIndex::CALL_SITES));

        foreach ($methods as $method) {
            self::reorder($method, $orders[$method->target()], $calls);
        }
    }

    /**
     * Reorders the method and its calls, or lists why it cannot.
     *
     * @param  TreeMethod  $method
     * @param  list<int>  $order
     * @param  MethodCallIndex  $calls
     * @return void
     */
    private static function reorder(TreeMethod $method, array $order, MethodCallIndex $calls): void
    {
        $found = $calls->callsOf($method->target());
        $sites = array_column($found, 1);
        $reason = $calls->untiedReasonOf($method->target()) ?? (ArgumentReorderer::arePlain($sites) ? null : 'called with a list of arguments or as a callable');

        if ($reason !== null) {
            fwrite(STDERR, "{$method->file->path}:{$method->method->getStartLine()}\t{$method->target()} is {$reason}: fix by hand\n");

            return;
        }

        ArgumentReorderer::reorder($method->method, $order, $sites);

        foreach ([
            $method->file,
            ...array_column($found, 0),
        ] as $file) {
            $file->markChanged();
        }
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'a loose value moves behind the Data at the method, in its doc comment and at each call; a named argument stays',
                        new LooseValueMover(),
                        [
                            'tests/Fixtures/RefactorTools/LooseValues/Lamp.php',
                            'tests/Fixtures/RefactorTools/LooseValues/LampData.php',
                            'tests/Fixtures/RefactorTools/LooseValues/LampDimmer.php',
                        ],
                    ),
                ];
            }
        };
    }
}
